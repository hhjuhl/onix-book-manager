<?php
/**
 * Identifier, date and version tests.
 *
 * @package Onix_Book_Manager
 */

class OBM_Identifier_Test extends OBM_Test_Case {

	public function test_isbn(): void {
		$this->assertTrue( OBM_Identifier::is_isbn13( '978-87-945731-9-1' ) );
		$this->assertFalse( OBM_Identifier::is_isbn13( '9788794573192' ), 'Wrong check digit' );
		$this->assertFalse( OBM_Identifier::is_isbn13( '8794573191' ) );
	}

	public function test_periodical_barcode_is_ean_but_not_isbn(): void {
		$this->assertTrue( OBM_Identifier::is_ean13( '9771903418001' ) );
		$this->assertFalse( OBM_Identifier::is_isbn13( '9771903418001' ) );
	}

	public function test_issn(): void {
		$this->assertTrue( OBM_Identifier::is_issn( '1903-4180' ) );
		$this->assertTrue( OBM_Identifier::is_issn( '2434-561x' ) );
		$this->assertFalse( OBM_Identifier::is_issn( '1903-4181' ) );
	}

	public function test_dates(): void {
		$this->assertSame( '2026-06-08', OBM_Converter::parse_date( '8. juni 2026' ) );
		$this->assertSame( '2026-06-08', OBM_Converter::parse_date( '08-06-2026' ) );
		$this->assertSame( '', OBM_Converter::parse_date( '31. februar 2026' ) );
		$this->assertSame( '', OBM_Converter::parse_date( '8. foo 2026' ) );
	}

	public function test_version_is_the_same_everywhere(): void {
		$root   = dirname( __DIR__ );
		$header = get_file_data( $root . '/onix-book-manager.php', array( 'version' => 'Version' ) );
		$this->assertMatchesRegularExpression( '/^\d+\.\d+\.\d+(-[0-9A-Za-z.-]+)?$/', OBM_VERSION );
		$this->assertSame( OBM_VERSION, $header['version'] );
		$this->assertStringContainsString( 'Stable tag: ' . OBM_VERSION . "\n", file_get_contents( $root . '/readme.txt' ) );
		$this->assertStringContainsString( '## [' . OBM_VERSION . ']', file_get_contents( $root . '/CHANGELOG.md' ) );
	}
}
