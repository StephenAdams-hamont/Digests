<?php
/**
 * Standalone regression tests: php tests/unread_selection.php
 * No installed phpBB or database is required.
 */
require_once __DIR__ . '/../core/unread_selection.php';

use phpbbservices\digests\core\unread_selection;

function post(int $id, int $time, int $forum = 1, int $topic = 11): array
{
	return array('post_id' => $id, 'post_time' => $time, 'forum_id' => $forum, 'topic_id' => $topic);
}

function mark(int $time, int $id): array
{
	return array('last_processed_time' => $time, 'last_processed_post_id' => $id);
}

function check($actual, $expected, string $description): void
{
	if ($actual !== $expected)
	{
		fwrite(STDERR, "FAIL: " . $description . PHP_EOL);
		fwrite(STDERR, var_export($actual, true) . PHP_EOL);
		exit(1);
	}
	echo "PASS: " . $description . PHP_EOL;
}

function ids(array $plan): array
{
	return array_column($plan['posts'], 'post_id');
}

$posts = array(post(105, 1060), post(102, 1020), post(101, 1010),
	post(104, 1030, 2, 22), post(103, 1020), post(99, 999));

$initial = array(1 => mark(1000, 100));
$plan = unread_selection::plan($posts, $initial, array(11 => 1010), array(), 1000, 1000, 1060);
check(ids($plan), array(102, 103, 104), 'filter archive, already-read and future posts; sort by time and ID');
check($plan['watermarks'], array(1 => mark(1020, 103), 2 => mark(1030, 104)), 'independent forum checkpoints');
check($initial, array(1 => mark(1000, 100)), 'planning does not mutate stored input');

$retry = unread_selection::plan($posts, $initial, array(11 => 1010), array(), 1000, 1000, 1060);
check($retry, $plan, 'failed delivery or preview can retry unchanged');
$next = unread_selection::plan($posts, $plan['watermarks'], array(), array(), 1000, 1000, 1061);
check(ids($next), array(105), 'successful delivery excludes previously processed posts');

$limited = unread_selection::plan($posts, $initial, array(11 => 1010), array(), 1000, 1000, 1060, 1);
check(ids($limited), array(102), 'cap selects oldest unread first');
check($limited['watermarks'], array(1 => mark(1020, 102)), 'cap does not advance past unsent same-second post');
$remaining = unread_selection::plan($posts, $limited['watermarks'], array(11 => 1010), array(), 1000, 1000, 1060);
check(ids($remaining), array(103, 104), 'next run includes remaining same-second post and another forum');

$lines = array(post(201, 1000, 3, 31), post(202, 1001, 3, 31));
$read = unread_selection::plan($lines, array(), array(), array(3 => 1001), 0, 1000, 1100);
check(ids($read), array(), 'all posts already read');
check($read['watermarks'], array(3 => mark(1001, 202)), 'all-read scan proposes checkpoint without email');
check(ids(unread_selection::plan($lines, array(), array(), array(), 0, 1000, 1100)), array(201, 202), 'initial cutoff is inclusive');
check(unread_selection::read_mark(11, 1, array(11 => 90), array(1 => 95), 100), 90, 'explicit topic mark wins');
check(unread_selection::read_mark(11, 1, array(), array(1 => 95), 100), 95, 'forum fallback');
check(unread_selection::read_mark(11, 1, array(), array(), 100), 100, 'global fallback');
check(unread_selection::read_mark(11, 1, array(11 => 0), array(1 => 95), 100), 0, 'explicit zero is not missing');
check(ids(unread_selection::plan(array(post(302, 1050), post(302, 1050)), array(), array(), array(), 0, 1000, 1100)), array(302), 'same candidate is not selected twice');

try
{
	unread_selection::plan($posts, array(), array(), array(), 0, 0, 1100);
	throw new RuntimeException('Expected invalid cutoff to be rejected');
}
catch (InvalidArgumentException $e)
{
	echo "PASS: refuses missing archive cutoff" . PHP_EOL;
}

echo "Unread selection regression tests passed." . PHP_EOL;
