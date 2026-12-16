<?php

namespace Tomorrow\WordPress\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a site admin wrote on the Support tab, checked and laid out as the email the studio receives.
 */
final class Report {

	const QUESTIONS = [
		'happened' => 'What happened',
		'steps'    => 'Steps to reproduce',
		'expected' => 'What should have happened',
		'page'     => 'Page it happens on',
		'browser'  => 'Browser',
	];

	public readonly Urgency $urgency;

	private array $answers;

	public function __construct( array $fields ) {
		$text = fn ( string $key ): string => is_string( $fields[ $key ] ?? null ) ? $fields[ $key ] : '';

		$this->urgency = Urgency::tryFrom( $text( 'urgency' ) ) ?? Urgency::Normal;
		$this->answers = [
			'subject'  => sanitize_text_field( $text( 'subject' ) ),
			'happened' => sanitize_textarea_field( $text( 'happened' ) ),
			'steps'    => sanitize_textarea_field( $text( 'steps' ) ),
			'expected' => sanitize_textarea_field( $text( 'expected' ) ),
			'page'     => esc_url_raw( trim( $text( 'page' ) ) ),
			'browser'  => sanitize_text_field( $text( 'browser' ) ),
			'name'     => sanitize_text_field( $text( 'name' ) ),
			'email'    => sanitize_email( $text( 'email' ) ),
		];
	}

	public function answers(): array {
		return [ ...$this->answers, 'urgency' => $this->urgency->value ];
	}

	public function errors(): array {
		return array_filter( [
			'subject'  => $this->answers['subject'] ? '' : 'Give the problem a short title.',
			'happened' => $this->answers['happened'] ? '' : 'Describe what happened.',
			'email'    => is_email( $this->answers['email'] ) ? '' : 'Enter an email address we can reply to.',
		] );
	}

	public function subject(): string {
		$host   = (string) parse_url( home_url(), PHP_URL_HOST );
		$urgent = Urgency::Urgent === $this->urgency ? 'Urgent: ' : '';

		return "[{$host}] {$urgent}{$this->answers['subject']}";
	}

	public function replyTo(): string {
		return trim( "{$this->answers['name']} <{$this->answers['email']}>" );
	}

	public function body( array $details ): string {
		$sections = [
			"From: {$this->replyTo()}\nSite: " . home_url() . "\nUrgency: {$this->urgency->label()}",
			...array_map( $this->section( ... ), array_keys( self::QUESTIONS ) ),
			$details ? "Site details\n------------\n" . implode( "\n", array_map( fn ( string $name ): string => "{$name}: {$details[ $name ]}", array_keys( $details ) ) ) : '',
		];

		return implode( "\n\n", array_filter( $sections ) ) . "\n";
	}

	private function section( string $key ): string {
		$answer = trim( $this->answers[ $key ] );
		$title  = self::QUESTIONS[ $key ];

		return $answer ? "{$title}\n" . str_repeat( '-', strlen( $title ) ) . "\n{$answer}" : '';
	}
}
