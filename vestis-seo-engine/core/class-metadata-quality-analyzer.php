<?php
/**
 * Portable advisory metadata quality assessment.
 */
final class VE_SEO_Core_Metadata_Quality_Analyzer {
	const TITLE_MIN = 30;
	const TITLE_MAX = 60;
	const DESCRIPTION_MIN = 120;
	const DESCRIPTION_MAX = 160;

	/**
	 * Assess resolved metadata. Length guidance is advisory, not a ranking guarantee.
	 *
	 * @param array $metadata Normalized metadata values.
	 * @return array
	 */
	public function analyze( array $metadata ) {
		$issues = array();
		$score = 100;
		$title = isset( $metadata['title'] ) && is_string( $metadata['title'] ) ? trim( $metadata['title'] ) : '';
		$description = isset( $metadata['description'] ) && is_string( $metadata['description'] ) ? trim( $metadata['description'] ) : '';
		$canonical = isset( $metadata['canonical_url'] ) && is_string( $metadata['canonical_url'] ) ? trim( $metadata['canonical_url'] ) : '';
		$robots = isset( $metadata['robots'] ) && is_array( $metadata['robots'] ) ? $metadata['robots'] : array();
		$open_graph = isset( $metadata['open_graph'] ) && is_array( $metadata['open_graph'] ) ? $metadata['open_graph'] : array();
		$title_length = $this->character_length( $title );
		$description_length = $this->character_length( $description );

		$this->add_text_issue( $issues, $score, 'title_missing', 'error', 'title', 'SEO title is missing.', $title, 25 );
		if ( '' !== $title && $title_length < self::TITLE_MIN ) {
			$this->add_issue( $issues, $score, 'title_short', 'warning', 'title', 'SEO title is shorter than the advisory range.', 5, array( 'length' => $title_length, 'length_unit' => 'Unicode code points', 'recommended_min' => self::TITLE_MIN, 'recommended_max' => self::TITLE_MAX ) );
		} elseif ( $title_length > self::TITLE_MAX ) {
			$this->add_issue( $issues, $score, 'title_long', 'warning', 'title', 'SEO title exceeds the advisory range and may be truncated or rewritten.', 5, array( 'length' => $title_length, 'length_unit' => 'Unicode code points', 'recommended_min' => self::TITLE_MIN, 'recommended_max' => self::TITLE_MAX ) );
		}

		$this->add_text_issue( $issues, $score, 'description_missing', 'error', 'description', 'Meta description is missing.', $description, 20 );
		if ( '' !== $description && $description_length < self::DESCRIPTION_MIN ) {
			$this->add_issue( $issues, $score, 'description_short', 'warning', 'description', 'Meta description is shorter than the advisory range.', 5, array( 'length' => $description_length, 'length_unit' => 'Unicode code points', 'recommended_min' => self::DESCRIPTION_MIN, 'recommended_max' => self::DESCRIPTION_MAX ) );
		} elseif ( $description_length > self::DESCRIPTION_MAX ) {
			$this->add_issue( $issues, $score, 'description_long', 'warning', 'description', 'Meta description exceeds the advisory range and may be truncated or rewritten.', 5, array( 'length' => $description_length, 'length_unit' => 'Unicode code points', 'recommended_min' => self::DESCRIPTION_MIN, 'recommended_max' => self::DESCRIPTION_MAX ) );
		}

		if ( '' === $canonical || false === filter_var( $canonical, FILTER_VALIDATE_URL ) || ! in_array( strtolower( (string) parse_url( $canonical, PHP_URL_SCHEME ) ), array( 'http', 'https' ), true ) ) {
			$this->add_issue( $issues, $score, 'canonical_missing_or_invalid', 'error', 'canonical_url', 'A valid HTTP or HTTPS canonical URL is missing.', 15 );
		}
		// noindex can be intentional (for example, utility or transactional pages).
		// Flag it for human review, but do not lower the content-quality score.
		if ( isset( $robots['index'] ) && false === $robots['index'] ) {
			$this->add_issue( $issues, $score, 'noindex_enabled', 'notice', 'robots.index', 'This entity is configured as noindex; confirm that this is intentional.', 0 );
		}
		if ( empty( $open_graph['title'] ) ) {
			$this->add_issue( $issues, $score, 'open_graph_title_missing', 'notice', 'open_graph.title', 'Open Graph title is not explicitly configured; social platforms may use another title.', 5 );
		}
		if ( empty( $open_graph['image'] ) ) {
			$this->add_issue( $issues, $score, 'open_graph_image_missing', 'notice', 'open_graph.image', 'Open Graph image is not explicitly configured; social platforms may select another image.', 5 );
		}

		return array(
			'score' => max( 0, $score ),
			'grade' => $this->grade( max( 0, $score ) ),
			'issues' => $issues,
			'issue_count' => count( $issues ),
			'guidance' => 'Advisory content checks only. This score is not a search-engine ranking factor or a guarantee of search-result display.',
		);
	}

	/**
	 * Count UTF-8 code points without requiring the optional mbstring extension.
	 *
	 * @param string $value UTF-8 text.
	 * @return int
	 */
	private function character_length( $value ) {
		if ( '' === $value ) { return 0; }
		if ( function_exists( 'mb_strlen' ) ) { return mb_strlen( $value, 'UTF-8' ); }
		$count = preg_match_all( '/[\\x00-\\x7F]|[\\xC0-\\xDF][\\x80-\\xBF]|[\\xE0-\\xEF][\\x80-\\xBF]{2}|[\\xF0-\\xF7][\\x80-\\xBF]{3}/', $value, $matches );
		return false === $count ? strlen( $value ) : $count;
	}

	private function add_text_issue( array &$issues, &$score, $code, $severity, $field, $message, $value, $deduction ) {
		if ( '' === $value ) { $this->add_issue( $issues, $score, $code, $severity, $field, $message, $deduction ); }
	}

	private function add_issue( array &$issues, &$score, $code, $severity, $field, $message, $deduction, array $details = array() ) {
		$score -= $deduction;
		$issues[] = array_merge( array(
			'code' => $code,
			'severity' => $severity,
			'field' => $field,
			'message' => $message,
			'deduction' => $deduction,
		), $details );
	}

	private function grade( $score ) {
		if ( $score >= 90 ) { return 'excellent'; }
		if ( $score >= 75 ) { return 'good'; }
		if ( $score >= 50 ) { return 'needs_attention'; }
		return 'poor';
	}
}
