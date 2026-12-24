<?php
/**
 * @package BignallRSAffiliateTools
 */

use PHPUnit\Framework\TestCase;
use BignallRSAffiliateTools\Ai\ReviewWriter;

final class ReviewWriterTest extends TestCase {

	public function test_keeps_the_owners_links_and_images_only(): void {
		$own = '<p>I love it. <a href="https://example.test/a?x=1&amp;y=2">My photos</a> <img src="https://example.test/bowl.png" alt="" /></p>';
		$out = ReviewWriter::clean(
			'<p>I love it. <a href="https://example.test/a?x=1&#038;y=2">My photos</a> and <a href="https://other.test/buy">buy here</a>.</p><img src="https://example.test/bowl.png" /><img src="https://other.test/pixel.gif" />',
			$own
		);
		$this->assertSame( '<p>I love it. <a href="https://example.test/a?x=1&#038;y=2">My photos</a> and buy here.</p><img src="https://example.test/bowl.png" />', $out );
	}

	public function test_an_empty_answer_is_empty(): void {
		$this->assertSame( '', ReviewWriter::clean( '<p> </p>', 'Mine' ) );
		$this->assertSame( '<p>Good bowl.</p>', ReviewWriter::clean( ' <p>Good bowl.</p> ', '' ) );
	}
}
