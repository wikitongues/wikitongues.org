<?php
/**
 * Raw records behind plan.md 3.3's example cases, shaped as
 * WT_Search_Index::fetch_raw() returns them. Names and fields follow the
 * real records; IDs are made up.
 */
class SearchFixture {

	const HAWAIIAN = 1;
	const RUSSIAN  = 8;
	const FINNISH  = 15;
	const JENNI    = 500;

	private static function lang( $id, $iso, $name, $alts = '', $autonym = '', $glotto = '', $videos = 0 ) {
		return (object) array(
			'ID'                => $id,
			'post_name'         => $iso,
			'post_title'        => $iso,
			'standard_name'     => $name,
			'alternate_names'   => $alts,
			'autonym'           => $autonym,
			'iso_code'          => $iso,
			'glottocode'        => $glotto,
			'speakers_recorded' => $videos ? serialize( range( 900, 899 + $videos ) ) : null, // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
		);
	}

	private static function post( $id, $title, array $fields = array() ) {
		return (object) array_merge(
			array(
				'ID'         => $id,
				'post_name'  => strtolower( str_replace( ' ', '-', $title ) ),
				'post_title' => $title,
			),
			$fields
		);
	}

	private static function video( $id, $slug, $title, $status = 'Public', $languages = array() ) {
		return (object) array(
			'ID'                 => $id,
			'post_name'          => $slug,
			'post_title'         => ucfirst( $slug ),
			'video_title'        => $title,
			'public_status'      => $status,
			'featured_languages' => serialize( array_map( 'strval', $languages ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
		);
	}

	private static function term( $id, $name ) {
		return (object) array(
			'term_id' => $id,
			'name'    => $name,
		);
	}

	public static function raw(): array {
		return array(
			'language'  => array(
				self::lang( 1, 'haw', 'Hawaiian', 'Hawaiian, ’Olelo Hawai’i, ’Olelo Hawai’i Makuahine', 'ʻŌlelo Hawaiʻi', 'hawa1245', 3 ),
				self::lang( 2, 'hwc', 'Hawai’i Pidgin', 'Hawai’i Creole English' ),
				self::lang( 3, 'mri', 'Maori', 'Maori, New Zealand Maori', 'te reo Maori', 'maor1246', 2 ),
				self::lang( 4, 'rar', 'Rarotongan', 'Cook Island, Cook Islands Maori, Kuki Airani, Maori', 'Te Reo Maori', '', 1 ),
				self::lang( 5, 'kat', 'Georgian', 'Georgian, Common Kartvelian, Gruzinski, Kartuli', 'ქართული', 'nucl1302', 2 ),
				self::lang( 6, 'oge', 'Old Georgian' ),
				self::lang( 7, 'fra', 'French', 'French, Français', 'Français', 'stan1290', 39 ),
				self::lang( 8, 'rus', 'Russian', 'Russian, Russki', 'русский язык (russkiy yazyk)', 'russ1263', 5 ),
				self::lang( 9, 'rsl', 'Russian Sign Language' ),
				self::lang( 10, 'sms', 'Skolt Sámi', 'Saami (Skolt), Kolta, Koltta, Lopar, Russian Lapp' ),
				self::lang( 11, 'bel', 'Belarusan', 'Belarusan, Belarusian, Belorussian, Bielorussian, Byelorussian' ),
				self::lang( 12, 'prg', 'Prussian', 'Prussian, Old Prussian' ),
				self::lang( 13, 'tah', 'Tahitian', 'Tahitian', 'Reo Tahiti' ),
				self::lang( 14, 'eus', 'Basque', 'Basque, Euskara, Euskera, Vascuense, Vasco', '', 'basq1248', 5 ),
				self::lang( 15, 'fin', 'Finnish', 'Finnish, Suomi', 'suomi', 'finn1318', 5 ),
				self::lang( 16, 'fkv', 'Kven Finnish', 'Kven, Finnish' ),
				self::lang( 17, 'mhz', 'Mor', 'Mor, Austronesian Mor' ),
			),
			'territory' => array(
				self::post( 100, 'Georgia' ),
				self::post( 101, 'French Polynesia' ),
				self::post( 102, 'Russian Federation', array( 'endonym' => 'Россия' ) ),
				self::post( 103, 'New Zealand', array( 'endonym' => 'Aotearoa' ) ),
			),
			'family'    => array(
				self::term( 200, 'Austronesian' ),
				self::term( 201, 'Austro-Asiatic' ),
			),
			'region'    => array(
				self::term( 300, 'Polynesia' ),
				self::term( 301, 'Australia &amp; New Zealand' ),
			),
			'fellow'    => array(
				self::post(
					400,
					'Kagiso Malefo',
					array(
						'first_name' => 'Kagiso',
						'last_name'  => 'Malefo',
					)
				),
			),
			'video'     => array(
				self::video( 500, 'jenni_20130303_fin', 'Jenni speaking Finnish', 'Public', array( 15 ) ),
				self::video( 501, 'jennifer_20200407_eng', 'Jennifer speaking English' ),
				self::video( 502, 'jennifer_20210101_eng', 'Jennifer speaking English' ),
				self::video( 503, 'jennifer_20180726_spa', 'Jennifer speaking Spanish' ),
				self::video( 504, 'paivi_fin', 'Päivi speaking Finnish', 'Public', array( 15 ) ),
				self::video( 505, 'hidden_fin', 'Aino speaking Finnish', 'Private', array( 15 ) ),
				self::video( 506, 'txeli_eus', 'Txeli speaking Euskara', 'Processing', array( 14 ) ),
				self::video( 507, 'andrey_rus', 'Andrey speaking Russian', 'Public', array( 8 ) ),
				self::video( 508, 'hawraz_ckb', 'Hawraz speaking Central Kurdish' ),
			),
		);
	}

	public static function rows(): array {
		return WT_Search_Index::build_rows( self::raw() );
	}
}
