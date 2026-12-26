<?php
/**
 * @package BignallRSAffiliateTools
 */

use PHPUnit\Framework\TestCase;
use BignallRSAffiliateTools\Ai\Writer;

final class WriterPagesTest extends TestCase {

	private static function store( string $page, bool $amazon = false ): array {
		return array(
			'name'   => 'Store',
			'page'   => $page,
			'amazon' => $amazon,
		);
	}

	public function test_reads_each_page_once_with_amazon_last(): void {
		$pages = Writer::pages( array( self::store( 'https://own.test/' ), self::store( 'https://amazon.com/x', true ), self::store( '' ), self::store( 'https://shop.test/a' ), self::store( 'https://shop.test/a' ) ) );
		$this->assertSame( array( 'https://own.test/', 'https://shop.test/a', 'https://amazon.com/x' ), $pages );
	}

	public function test_reads_five_at_most(): void {
		$this->assertCount( 5, Writer::pages( array_map( static fn ( int $n ): array => self::store( "https://shop.test/{$n}" ), range( 1, 8 ) ) ) );
	}
}
