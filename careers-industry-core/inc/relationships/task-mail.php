<?php
/**
 * Relationships: the two emails about staff tasks, both sent by the daily run (7 a.m. Chicago, cic_acct_daily).
 *
 * The Monday email lists a staff member's open tasks due by that Sunday, and any overdue, once per ISO week. The overdue
 * email goes the first run after a task's due date, once per due date, and only for a due date in the last 7 days, so an
 * import of old tasks or a missed run doesn't send a pile. Both go only to staff (Manage relationships), to the person the
 * task is assigned to, and both stamp what they sent only when the mail queue took the message.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

cic_email_def(
	'task_weekly',
	[
		'group'    => 'Staff tasks',
		'label'    => 'Tasks this week',
		'to'       => 'A staff member with open tasks due this week',
		'subject'  => 'Your tasks this week',
		'body'     => "# Your tasks this week\n\nHi {name}, here’s what’s due by Sunday, {sunday}, and anything overdue.\n\n{tasks}\n\n[Open My tasks]({link})\n\n~ You get this on Mondays when you have tasks due. Your calendar link on My tasks puts them in Outlook too.",
		'vars'     => [
			'name'   => 'Their first name',
			'sunday' => 'That week’s Sunday, such as Dec. 13',
			'tasks'  => 'The list of tasks, overdue first, each with its due date and what it is about',
			'link'   => 'My tasks',
		],
		'required' => [ 'tasks', 'link' ],
		'sample'   => [
			'name'   => 'Joey',
			'sunday' => 'Dec. 13',
			'tasks'  => cic_email_block( '<ul style="margin:0 0 12px;padding-left:20px;"><li>Send the portfolio book · Overdue since Dec. 4 · Acme Corp</li><li>Call Dana back · Due Dec. 9 · Dana Lee</li></ul>' ),
			'link'   => 'https://example.com/wp-admin/admin.php?page=cic-relationships&tab=tasks',
		],
	]
);

cic_email_def(
	'task_overdue',
	[
		'group'    => 'Staff tasks',
		'label'    => 'Task overdue',
		'to'       => 'The staff member the task is assigned to',
		'subject'  => 'Overdue: {task}',
		'body'     => "# {task} is overdue\n\nHi {name}, this was due {due}.{about}\n\n[Open the task]({link})\n\n~ You get one email the morning a task becomes overdue.",
		'vars'     => [
			'name'  => 'Their first name',
			'task'  => 'The task’s title',
			'due'   => 'The due date, such as Dec. 4',
			'about' => 'What it is about, as a sentence starting with a space (empty when it is about nothing)',
			'link'  => 'The task in My tasks',
		],
		'required' => [ 'task', 'link' ],
		'sample'   => [
			'name'  => 'Joey',
			'task'  => 'Send the portfolio book',
			'due'   => 'Dec. 4',
			'about' => ' It’s about Acme Corp.',
			'link'  => 'https://example.com/wp-admin/admin.php?page=cic-relationships&tab=tasks#task-12',
		],
	]
);

/** What a task is about as a sentence, " It’s about {Event, Organization, Contact}.", or '' for a task about nothing. Plain text: the email escapes its own values. */
function cic_task_about_line( array $row ): string {
	$names = array_values( array_filter( [ (string) ( $row['eventName'] ?? '' ), (string) ( $row['orgName'] ?? '' ), (string) ( $row['contactName'] ?? '' ) ], 'strlen' ) );
	return $names ? ' It’s about ' . implode( ', ', $names ) . '.' : '';
}

/** The Monday email's list: a <ul> with an <li> per task row, overdue first, as "Title · due line · what it is about", every value escaped. Pure. */
function cic_task_mail_list( array $rows, string $today ): string {
	usort( $rows, fn( $a, $b ) => [ $a['due'] >= $today, $a['due'] ] <=> [ $b['due'] >= $today, $b['due'] ] );
	$out = '<ul style="margin:0 0 12px;padding-left:20px;">';
	foreach ( $rows as $r ) {
		$about = array_filter( [ (string) ( $r['eventName'] ?? '' ), (string) ( $r['orgName'] ?? '' ), (string) ( $r['contactName'] ?? '' ) ], 'strlen' );
		$out  .= '<li>' . esc_html( (string) $r['title'] ) . ' · ' . esc_html( cic_task_due_line( (string) $r['due'], (string) $r['status'], (string) $r['doneOn'], $today ) ) . ( $about ? ' · ' . esc_html( implode( ', ', $about ) ) : '' ) . '</li>';
	}
	return $out . '</ul>';
}

/**
 * The daily run's task emails at $now (a Unix time): the Monday email, then the overdue emails. Does nothing unless the
 * module is on. Each stamp (the person's cic_task_week_mailed, the task's cic_task_overdue_mailed) is written only when the
 * mail queue took the message, so a run that couldn't queue is tried again by the next.
 *
 * @return array [ 'weekly' => emails queued, 'overdue' => emails queued ]
 */
function cic_task_tick( int $now ): array {
	$sent = [
		'weekly'  => 0,
		'overdue' => 0,
	];
	if ( ! cic_rel_on() ) {
		return $sent;
	}
	$today  = wp_date( 'Y-m-d', $now );
	$day    = DateTimeImmutable::createFromFormat( '!Y-m-d', $today );
	$sunday = $day->modify( '+6 days' )->format( 'Y-m-d' );
	$low    = $day->modify( '-7 days' )->format( 'Y-m-d' );
	$link   = admin_url( 'admin.php?page=cic-relationships&tab=tasks' );
	$open   = array_filter( cic_task_list( [] )['open'], fn( $r ) => '' !== $r['due'] );
	if ( '1' === wp_date( 'N', $now ) ) {
		$week = wp_date( 'o-\WW', $now );
		foreach ( cic_task_staff() as $u ) {
			$user = get_userdata( $u['id'] );
			if ( ! $user || ! $user->user_email || get_user_meta( $u['id'], 'cic_task_week_mailed', true ) === $week ) {
				continue;
			}
			$mine = array_filter( $open, fn( $r ) => $r['owner'] === $u['id'] && $r['due'] <= $sunday );
			if ( ! $mine ) {
				continue;
			}
			$queued = cic_email_queue(
				'task_weekly',
				$user->user_email,
				[
					'name'   => $user->first_name ?: ( explode( ' ', (string) $u['name'] )[0] ?: 'there' ),
					'sunday' => cic_task_ap_date( $sunday, $today ),
					'tasks'  => cic_email_block( cic_task_mail_list( $mine, $today ) ),
					'link'   => $link,
				]
			);
			if ( $queued ) { // not queued: a rerun today tries again
				update_user_meta( $u['id'], 'cic_task_week_mailed', $week );
				++$sent['weekly'];
			}
		}
	}
	foreach ( $open as $row ) {
		if ( $row['due'] < $low || $row['due'] >= $today || ! cic_task_owner_ok( $row['owner'] ) ) {
			continue;
		}
		if ( get_post_meta( $row['id'], 'cic_task_overdue_mailed', true ) === $row['due'] ) {
			continue;
		}
		$user = get_userdata( $row['owner'] );
		if ( ! $user || ! $user->user_email ) {
			continue;
		}
		$title  = '' === trim( wp_strip_all_tags( $row['title'] ) ) ? 'Untitled task' : $row['title']; // the subject has its tags stripped: never leave it empty
		$queued = cic_email_queue(
			'task_overdue',
			$user->user_email,
			[
				'name'  => $user->first_name ?: ( explode( ' ', (string) $user->display_name )[0] ?: 'there' ),
				'task'  => $title,
				'due'   => cic_task_ap_date( $row['due'], $today ),
				'about' => cic_task_about_line( $row ),
				'link'  => $link . '#task-' . $row['id'],
			]
		);
		if ( $queued ) {
			update_post_meta( $row['id'], 'cic_task_overdue_mailed', $row['due'] );
			++$sent['overdue'];
		}
	}
	return $sent;
}
