<?php

namespace Tomorrow\WordPress\Tests\Unit;

use Tomorrow\WordPress\Tests\TestCase;
use Tomorrow\WordPress\Updates\Channel;

class ChannelTest extends TestCase {

	public function test_a_site_behind_or_level_with_its_channel_is_shown_the_channels_release(): void {
		$this->assertSame( '0.5.3', Channel::Stable->latest( '0.5.3', '0.5.2' ) );
		$this->assertSame( '0.5.3', Channel::Stable->latest( '0.5.3', '0.5.3' ) );
	}

	public function test_a_site_ahead_of_its_channel_is_told_so(): void {
		$this->assertSame( '0.3.0. This site runs a newer version than Stable has released.', Channel::Stable->latest( '0.3.0', '0.5.2' ) );
		$this->assertSame( '0.5.2. This site runs a newer version than Early has released.', Channel::Early->latest( '0.5.2', '0.10.0' ) );
	}
}
