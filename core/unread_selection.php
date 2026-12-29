<?php
/**
 * @package phpBB Extension - Digests
 * @license http://opensource.org/licenses/gpl-2.0.php GNU General Public License v2
 */

namespace phpbbservices\digests\core;

/**
 * Pure selection logic. No database writes or mail delivery.
 *
 * Call once per recipient with candidates that have already passed permission,
 * visibility, subscription and content filters. The caller must obtain native
 * database read tracking for this recipient (not the cron/administrator user).
 */
class unread_selection
{
	private static function compare(int $time_a, int $id_a, int $time_b, int $id_b): int
	{
		return ($time_a <=> $time_b) ?: ($id_a <=> $id_b);
	}

	/**
	 * Mirror phpBB's database topic tracking fallback: topic, forum, then
	 * user_lastmark. A missing row is not the same as an explicit zero mark.
	 */
	public static function read_mark(int $topic_id, int $forum_id, array $topic_marks, array $forum_marks, int $user_lastmark): int
	{
		return (int) ($topic_marks[$topic_id] ?? $forum_marks[$forum_id] ?? $user_lastmark);
	}

	/**
	 * Select the oldest eligible unread posts first, independently of display
	 * sort order. Return proposed checkpoints, never advance persistent state.
	 *
	 * @param array $posts Candidate rows with post_id, post_time, forum_id, topic_id.
	 * @param array $watermarks Stored checkpoints, keyed by forum ID.
	 * @param array $topic_marks Native topic ID => mark_time.
	 * @param array $forum_marks Native forum ID => mark_time.
	 * @param int $user_lastmark Native user_lastmark.
	 * @param int $start_time Earliest eligible timestamp (inclusive).
	 * @param int $before Captured run cutoff (exclusive).
	 * @param int $max_posts Zero means unlimited.
	 * @return array Selected posts and changed checkpoints keyed by forum.
	 * Persist checkpoints only after all selected posts are successfully
	 * dispatched, or after a scan that contains no selected posts; never for
	 * a preview, failed run or partial delivery.
	 */
	public static function plan(array $posts, array $watermarks, array $topic_marks, array $forum_marks,
		int $user_lastmark, int $start_time, int $before, int $max_posts = 0): array
	{
		if ($start_time <= 0 || $before <= 0 || $max_posts < 0)
		{
			throw new \InvalidArgumentException('Invalid unread digest bounds');
		}

		usort($posts, static function (array $a, array $b): int
		{
			return self::compare((int) $a['post_time'], (int) $a['post_id'],
				(int) $b['post_time'], (int) $b['post_id']);
		});

		$selected = array();
		$changed = array();

		foreach ($posts as $post)
		{
			$time = (int) $post['post_time'];
			$id = (int) $post['post_id'];
			$forum_id = (int) $post['forum_id'];
			$topic_id = (int) $post['topic_id'];

			if ($id <= 0 || $time < $start_time || $time >= $before)
			{
				continue;
			}

			$mark = $changed[$forum_id] ?? $watermarks[$forum_id] ?? array(
				'last_processed_time' => $start_time,
				'last_processed_post_id' => 0,
			);
			if (self::compare($time, $id, (int) $mark['last_processed_time'],
				(int) $mark['last_processed_post_id']) <= 0)
			{
				continue;
			}

			$unread = $time > self::read_mark($topic_id, $forum_id, $topic_marks, $forum_marks, $user_lastmark);
			if ($unread)
			{
				if ($max_posts > 0 && count($selected) >= $max_posts)
				{
					// Never pass over an eligible unsent post. Remaining
					// candidates will be reconsidered on a later run.
					break;
				}
				$selected[] = $post;
			}

			$changed[$forum_id] = array(
				'last_processed_time' => $time,
				'last_processed_post_id' => $id,
			);
		}

		return array('posts' => $selected, 'watermarks' => $changed);
	}
}
