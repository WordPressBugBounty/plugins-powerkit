<?php
/**
 * Register Connect List
 *
 * @package    Powerkit
 * @subpackage Modules/Helper
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add all items to list
 *
 * @param array $list Array social list.
 */
function powerkit_connect_total( $list = array() ) {

	// Facebook.
	$list['facebook'] = array(
		'id'   => 'facebook',
		'name' => esc_html__( 'Facebook', 'powerkit' ),
	);

	// Instagram.
	$list['instagram'] = array(
		'id'   => 'instagram',
		'name' => esc_html__( 'Instagram', 'powerkit' ),
	);

	// X (Twitter).
	$list['twitter'] = array(
		'id'   => 'twitter',
		'name' => esc_html__( 'X (Twitter)', 'powerkit' ),
	);

	// Counters: the site's own keys for follower counts.
	$list['counters'] = array(
		'id'     => 'counters',
		'name'   => esc_html__( 'Counters', 'powerkit' ),
		'fields' => array(
			array(
				'key'         => 'powerkit_connect_youtube_key',
				'caption'     => esc_html__( 'YouTube Data API key', 'powerkit' ),
				'instruction' => esc_html__( 'Create an API key with the YouTube Data API v3 enabled in Google Cloud Console.', 'powerkit' ) . ' ' . esc_html__( 'Without a key the counter keeps its last number, or stays hidden if it never had one.', 'powerkit' ),
			),
			array(
				'key'         => 'powerkit_connect_telegram_token',
				'caption'     => esc_html__( 'Telegram bot token', 'powerkit' ),
				'instruction' => esc_html__( 'Create a bot with @BotFather and add it to your channel.', 'powerkit' ) . ' ' . esc_html__( 'Without a key the counter keeps its last number, or stays hidden if it never had one.', 'powerkit' ),
			),
			array(
				'key'         => 'powerkit_connect_vimeo_token',
				'caption'     => esc_html__( 'Vimeo access token', 'powerkit' ),
				'instruction' => esc_html__( 'Generate a personal access token with public scope in the Vimeo developer area.', 'powerkit' ) . ' ' . esc_html__( 'Without a key the counter keeps its last number, or stays hidden if it never had one.', 'powerkit' ),
			),
			array(
				'key'         => 'powerkit_connect_vk_token',
				'caption'     => esc_html__( 'VK service token', 'powerkit' ),
				'instruction' => esc_html__( 'Create an app in the VK developer area and copy its service token.', 'powerkit' ) . ' ' . esc_html__( 'Without a key the counter keeps its last number, or stays hidden if it never had one.', 'powerkit' ),
			),
		),
	);

	return $list;
}
add_filter( 'powerkit_register_connect_list', 'powerkit_connect_total' );
