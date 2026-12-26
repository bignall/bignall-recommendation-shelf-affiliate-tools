<?php
/**
 * @package BignallRSAffiliateTools
 */

use PHPUnit\Framework\TestCase;
use BignallRSAffiliateTools\Ai\Apply;

final class ApplyTest extends TestCase {

	public function test_headings_and_paragraphs(): void {
		$this->assertSame(
			"<p>Plain rings.</p>\n\n<h3>Ways to eat them</h3>\n\n<p>With milk.</p>\n\n<p>Dry.</p>",
			Apply::notesHtml( "Plain rings.\n\n## Ways to eat them\nWith milk.\n\nDry." )
		);
	}

	public function test_a_hash_inside_text_is_not_a_heading(): void {
		$this->assertSame( '<p>Pick #1 is this. #dogs</p>', Apply::notesHtml( 'Pick #1 is this. #dogs' ) );
		$this->assertSame( '', Apply::notesHtml( '' ) );
	}
}
