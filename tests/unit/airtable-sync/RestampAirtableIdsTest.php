<?php
use WP_Mock\Tools\TestCase;

/** Plan 2.2: the 15 coded places move from their Territories records to their Nations records. */
class RestampAirtableIdsTest extends TestCase {

	private const OLD = 'recguDPgV3cIXLO34';
	private const NEW = 'recKn6IozoVV4Imye';

	private function moves(): array {
		return array(
			array(
				'from' => self::OLD,
				'to'   => self::NEW,
				'name' => 'Guam',
			),
		);
	}

	public function test_moves_the_post_holding_the_old_id() {
		$plan = wt_plan_airtable_id_restamps( $this->moves(), array( self::OLD => 21219 ) );

		$this->assertSame( array( 21219 => self::NEW ), $plan['restamp'] );
		$this->assertSame( 0, $plan['already'] );
	}

	public function test_second_run_plans_nothing() {
		$plan = wt_plan_airtable_id_restamps( $this->moves(), array( self::NEW => 21219 ) );

		$this->assertSame( array(), $plan['restamp'] );
		$this->assertSame( 1, $plan['already'] );
	}

	public function test_both_ids_on_posts_is_a_conflict_left_alone() {
		$plan = wt_plan_airtable_id_restamps(
			$this->moves(),
			array(
				self::OLD => 21219,
				self::NEW => 99,
			)
		);

		$this->assertSame( array(), $plan['restamp'] );
		$this->assertCount( 1, $plan['conflicts'] );
	}

	public function test_neither_id_on_a_post_is_reported_missing() {
		$plan = wt_plan_airtable_id_restamps( $this->moves(), array() );

		$this->assertSame( array(), $plan['restamp'] );
		$this->assertSame( array( 'Guam: no post holds recguDPgV3cIXLO34 or recKn6IozoVV4Imye' ), $plan['missing'] );
	}

	public function test_titles_are_never_matched() {
		// A post titled "Guam" with no ID is not a holder: nothing to move.
		$plan = wt_plan_airtable_id_restamps( $this->moves(), array( 'recOTHERxxxxxxxxx' => 21219 ) );

		$this->assertSame( array(), $plan['restamp'] );
		$this->assertCount( 1, $plan['missing'] );
	}
}
