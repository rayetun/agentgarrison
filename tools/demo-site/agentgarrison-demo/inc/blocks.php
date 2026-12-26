<?php
/**
 * Small helpers that write core block markup the way each block's save()
 * does, so the editor opens every page without "unexpected content".
 *
 * Text passed in is trusted markup written in this plugin (it may hold
 * <strong>, <a> and <code>); nothing here takes visitor input.
 *
 * @package AgentGarrisonDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Block comment attributes, or an empty string.
 *
 * @param array<string, mixed> $attrs Attributes.
 * @return string
 */
function agdemo_attrs( array $attrs ): string {
	$attrs = array_filter( $attrs, static fn( $v ) => null !== $v && '' !== $v && array() !== $v );
	return $attrs ? ' ' . serialize_block_attributes( $attrs ) : '';
}

/**
 * A class attribute, or an empty string.
 *
 * @param string ...$names Class names, empty ones skipped.
 * @return string
 */
function agdemo_class( string ...$names ): string {
	$names = trim( implode( ' ', array_filter( $names ) ) );
	return '' === $names ? '' : ' class="' . esc_attr( $names ) . '"';
}

/**
 * A dynamic block with no inner markup.
 *
 * @param string               $name  Block name, such as "rayec/calendar".
 * @param array<string, mixed> $attrs Attributes.
 * @return string
 */
function agdemo_dyn( string $name, array $attrs = array() ): string {
	return '<!-- wp:' . $name . agdemo_attrs( $attrs ) . ' /-->';
}

/**
 * A group.
 *
 * @param string               $inner Inner blocks.
 * @param array<string, mixed> $args  class, align, anchor, tag, layout (array), content (contentSize).
 * @return string
 */
function agdemo_group( string $inner, array $args = array() ): string {
	$tag    = $args['tag'] ?? 'div';
	$layout = $args['layout'] ?? array( 'type' => 'constrained' );
	if ( ! empty( $args['content'] ) ) {
		$layout['contentSize'] = $args['content'];
	}
	$attrs = array(
		'tagName'   => 'div' === $tag ? null : $tag,
		'anchor'    => $args['anchor'] ?? null,
		'align'     => $args['align'] ?? null,
		'className' => $args['class'] ?? null,
		'layout'    => $layout,
	);
	$id = ! empty( $args['anchor'] ) ? ' id="' . esc_attr( $args['anchor'] ) . '"' : '';
	return '<!-- wp:group' . agdemo_attrs( $attrs ) . ' --><' . $tag . agdemo_class( 'wp-block-group', ! empty( $args['align'] ) ? 'align' . $args['align'] : '', $args['class'] ?? '' ) . $id . '>' . $inner . '</' . $tag . '><!-- /wp:group -->';
}

/**
 * A heading.
 *
 * @param string $text   Text (markup allowed).
 * @param int    $level  1 to 6.
 * @param string $class  Extra class.
 * @param string $anchor ID.
 * @return string
 */
function agdemo_h( string $text, int $level = 2, string $class = '', string $anchor = '' ): string {
	$attrs = array(
		'level'     => 2 === $level ? null : $level,
		'anchor'    => $anchor,
		'className' => $class,
	);
	$id = '' !== $anchor ? ' id="' . esc_attr( $anchor ) . '"' : '';
	return '<!-- wp:heading' . agdemo_attrs( $attrs ) . ' --><h' . $level . agdemo_class( 'wp-block-heading', $class ) . $id . '>' . $text . '</h' . $level . '><!-- /wp:heading -->';
}

/**
 * A paragraph.
 *
 * @param string $text  Text (markup allowed).
 * @param string $class Extra class.
 * @return string
 */
function agdemo_p( string $text, string $class = '' ): string {
	return '<!-- wp:paragraph' . agdemo_attrs( array( 'className' => $class ) ) . ' --><p' . agdemo_class( $class ) . '>' . $text . '</p><!-- /wp:paragraph -->';
}

/**
 * A list.
 *
 * @param string[] $items   Items (markup allowed).
 * @param string   $class   Extra class.
 * @param bool     $ordered Numbered.
 * @return string
 */
function agdemo_list( array $items, string $class = '', bool $ordered = false ): string {
	$tag   = $ordered ? 'ol' : 'ul';
	$inner = '';
	foreach ( $items as $item ) {
		$inner .= '<!-- wp:list-item --><li>' . $item . '</li><!-- /wp:list-item -->';
	}
	$attrs = array(
		'ordered'   => $ordered ? true : null,
		'className' => $class,
	);
	return '<!-- wp:list' . agdemo_attrs( $attrs ) . ' --><' . $tag . agdemo_class( 'wp-block-list', $class ) . '>' . $inner . '</' . $tag . '><!-- /wp:list -->';
}

/**
 * A row of buttons.
 *
 * @param array<int, array{0: string, 1: string, 2?: string}> $buttons [text, url, class].
 * @param string                                             $class   Extra class on the row.
 * @return string
 */
function agdemo_buttons( array $buttons, string $class = '' ): string {
	$inner = '';
	foreach ( $buttons as $b ) {
		$bc     = $b[2] ?? '';
		$inner .= '<!-- wp:button' . agdemo_attrs( array( 'className' => $bc ) ) . ' --><div' . agdemo_class( 'wp-block-button', $bc ) . '><a class="wp-block-button__link wp-element-button" href="' . esc_url( $b[1] ) . '">' . $b[0] . '</a></div><!-- /wp:button -->';
	}
	return '<!-- wp:buttons' . agdemo_attrs( array( 'className' => $class ) ) . ' --><div' . agdemo_class( 'wp-block-buttons', $class ) . '>' . $inner . '</div><!-- /wp:buttons -->';
}

/**
 * Columns.
 *
 * @param array<int, array{0: string, 1?: string, 2?: string}> $cols  [inner, width such as "40%", class].
 * @param string                                              $class Extra class.
 * @return string
 */
function agdemo_columns( array $cols, string $class = '' ): string {
	$inner = '';
	foreach ( $cols as $c ) {
		$width  = $c[1] ?? '';
		$cc     = $c[2] ?? '';
		$attrs  = array(
			'width'     => $width,
			'className' => $cc,
		);
		$style  = '' !== $width ? ' style="flex-basis:' . esc_attr( $width ) . '"' : '';
		$inner .= '<!-- wp:column' . agdemo_attrs( $attrs ) . ' --><div' . agdemo_class( 'wp-block-column', $cc ) . $style . '>' . $c[0] . '</div><!-- /wp:column -->';
	}
	return '<!-- wp:columns' . agdemo_attrs( array( 'className' => $class ) ) . ' --><div' . agdemo_class( 'wp-block-columns', $class ) . '>' . $inner . '</div><!-- /wp:columns -->';
}

/**
 * An image from the media library.
 *
 * @param int    $id      Attachment ID.
 * @param string $caption Caption (markup allowed), or empty.
 * @param string $class   Extra class.
 * @param string $size    Size slug.
 * @return string
 */
function agdemo_image( int $id, string $caption = '', string $class = '', string $size = 'large' ): string {
	if ( ! $id ) {
		return '';
	}
	$src = wp_get_attachment_image_url( $id, $size );
	if ( ! $src ) {
		return '';
	}
	$alt   = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
	$attrs = array(
		'id'              => $id,
		'sizeSlug'        => $size,
		'linkDestination' => 'none',
		'className'       => $class,
	);
	$cap = '' !== $caption ? '<figcaption class="wp-element-caption">' . $caption . '</figcaption>' : '';
	return '<!-- wp:image' . agdemo_attrs( $attrs ) . ' --><figure' . agdemo_class( 'wp-block-image', 'size-' . $size, $class ) . '><img src="' . esc_url( set_url_scheme( $src, 'https' === wp_parse_url( home_url(), PHP_URL_SCHEME ) ? 'https' : 'http' ) ) . '" alt="' . esc_attr( $alt ) . '" class="wp-image-' . (int) $id . '"/>' . $cap . '</figure><!-- /wp:image -->';
}

/**
 * A question and answer that opens.
 *
 * @param string $summary Question.
 * @param string $inner   Answer blocks.
 * @return string
 */
function agdemo_details( string $summary, string $inner ): string {
	return '<!-- wp:details --><details class="wp-block-details"><summary>' . $summary . '</summary>' . $inner . '</details><!-- /wp:details -->';
}

/**
 * A table.
 *
 * @param string[]   $head  Header cells.
 * @param string[][] $rows  Body rows.
 * @param string     $class Extra class.
 * @param string     $caption Caption.
 * @return string
 */
function agdemo_table( array $head, array $rows, string $class = '', string $caption = '' ): string {
	$h = '<thead><tr>' . implode( '', array_map( static fn( $c ) => '<th>' . $c . '</th>', $head ) ) . '</tr></thead>';
	$b = '<tbody>';
	foreach ( $rows as $row ) {
		$b .= '<tr>' . implode( '', array_map( static fn( $c ) => '<td>' . $c . '</td>', $row ) ) . '</tr>';
	}
	$b  .= '</tbody>';
	$cap = '' !== $caption ? '<figcaption class="wp-element-caption">' . $caption . '</figcaption>' : '';
	return '<!-- wp:table' . agdemo_attrs( array( 'className' => $class ) ) . ' --><figure' . agdemo_class( 'wp-block-table', $class ) . '><table class="has-fixed-layout">' . $h . $b . '</table>' . $cap . '</figure><!-- /wp:table -->';
}

/**
 * A code block. The text is escaped here.
 *
 * @param string $code Plain text.
 * @return string
 */
function agdemo_code( string $code ): string {
	return '<!-- wp:code --><pre class="wp-block-code"><code>' . esc_html( $code ) . '</code></pre><!-- /wp:code -->';
}

/**
 * Raw HTML, for the few pieces no core block can hold.
 *
 * @param string $html Markup.
 * @return string
 */
function agdemo_html( string $html ): string {
	return '<!-- wp:html -->' . $html . '<!-- /wp:html -->';
}

/**
 * A shortcode block.
 *
 * @param string $code Shortcode.
 * @return string
 */
function agdemo_shortcode( string $code ): string {
	return '<!-- wp:shortcode -->' . $code . '<!-- /wp:shortcode -->';
}

/**
 * One band of a page: a full-width section with its content in a column.
 *
 * @param string $inner  Inner blocks.
 * @param string $mod    Modifier classes, such as "is-tint" or "is-dark".
 * @param string $anchor ID.
 * @param string $width  Content width.
 * @return string
 */
function agdemo_band( string $inner, string $mod = '', string $anchor = '', string $width = '1200px' ): string {
	return agdemo_group(
		$inner,
		array(
			'align'   => 'full',
			'class'   => trim( 'ag-band ' . $mod ),
			'anchor'  => $anchor,
			'tag'     => 'section',
			'content' => $width,
		)
	);
}

/**
 * A section heading with its one-line introduction.
 *
 * @param string $title Heading.
 * @param string $intro Introduction, or empty.
 * @param string $class Extra class on the wrapper.
 * @return string
 */
function agdemo_head( string $title, string $intro = '', string $class = '' ): string {
	$inner = agdemo_h( $title, 2, 'ag-title' ) . ( '' !== $intro ? agdemo_p( $intro, 'ag-intro' ) : '' );
	return agdemo_group( $inner, array( 'class' => trim( 'ag-head ' . $class ), 'layout' => array( 'type' => 'default' ) ) );
}

/**
 * A line icon, drawn in the text colour. Decorative: always beside words
 * that say the same thing.
 *
 * @param string $name Icon name.
 * @return string
 */
function agdemo_icon( string $name ): string {
	$paths = array(
		'file'     => '<path d="M14 3.5H7A1.5 1.5 0 0 0 5.5 5v14A1.5 1.5 0 0 0 7 20.5h10a1.5 1.5 0 0 0 1.5-1.5V8z"/><path d="M14 3.5V8h4.5M8.5 12.5h7M8.5 16h5"/>',
		'robot'    => '<rect x="4.5" y="7.5" width="15" height="11" rx="3"/><path d="M12 4v3.5M9.5 12.5v1M14.5 12.5v1M2.5 12v3M21.5 12v3"/><circle cx="12" cy="3.5" r="1"/>',
		'markdown' => '<rect x="2.5" y="5.5" width="19" height="13" rx="2.5"/><path d="M6 15V9l2.5 3L11 9v6M15.5 9v6M13.5 13l2 2 2-2"/>',
		'brackets' => '<path d="M8.5 4H6a1.5 1.5 0 0 0-1.5 1.5v13A1.5 1.5 0 0 0 6 20h2.5M15.5 4H18a1.5 1.5 0 0 1 1.5 1.5v13A1.5 1.5 0 0 1 18 20h-2.5"/>',
		'chat'     => '<path d="M20.5 12a7.5 7.5 0 0 1-11 6.6L4 20l1.4-4.9A7.5 7.5 0 1 1 20.5 12z"/><path d="M9 11h6M9 14h4"/>',
		'link'     => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
		'gauge'    => '<path d="M4 17a8 8 0 1 1 16 0"/><path d="M12 17l4-5.5"/><circle cx="12" cy="17" r="1.2"/>',
		'plug'     => '<path d="M9 3.5v4M15 3.5v4M6.5 7.5h11v3a5.5 5.5 0 0 1-11 0z"/><path d="M12 16v4.5"/>',
		'report'   => '<rect x="4.5" y="3.5" width="15" height="17" rx="2"/><path d="M8.5 16v-3M12 16V9.5M15.5 16v-5"/>',
		'chart'    => '<path d="M3.5 3.5v17h17"/><path d="M7 15l3.5-4 3 2.5 5-6.5"/>',
		'shield'   => '<path d="M12 3l7 3v5.5c0 4.4-2.9 8.2-7 9.5-4.1-1.3-7-5.1-7-9.5V6z"/><path d="M9.2 12.2l2 2 3.6-3.6"/>',
		'search'   => '<circle cx="11" cy="11" r="6.5"/><path d="M20.5 20.5l-4.9-4.9"/>',
		'check'    => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
		'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="ag-icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/**
 * A card: an optional picture, a heading that links (the whole card is the
 * target, through the heading's link) and a line of text.
 *
 * @param array<string, mixed> $args image (ID), title, text, url, icon, class.
 * @return string
 */
function agdemo_card( array $args ): string {
	$title = esc_html( (string) $args['title'] );
	if ( ! empty( $args['url'] ) ) {
		$title = '<a href="' . esc_url( (string) $args['url'] ) . '">' . $title . '</a>';
	}
	$inner  = ! empty( $args['image'] ) ? agdemo_image( (int) $args['image'], '', 'ag-card__media', 'medium_large' ) : '';
	$inner .= ! empty( $args['icon'] ) ? agdemo_html( '<span class="ag-card__icon">' . agdemo_icon( (string) $args['icon'] ) . '</span>' ) : '';
	$inner .= agdemo_h( $title, (int) ( $args['level'] ?? 3 ), 'ag-card__title' );
	$inner .= ! empty( $args['text'] ) ? agdemo_p( (string) $args['text'], 'ag-card__text' ) : '';
	return agdemo_group(
		$inner,
		array(
			'class'  => trim( 'ag-card ' . ( ! empty( $args['url'] ) ? 'has-link ' : '' ) . ( $args['class'] ?? '' ) ),
			'layout' => array( 'type' => 'default' ),
		)
	);
}

/**
 * A grid of blocks, sized by the stylesheet (ag-grid--2, --3, --4).
 *
 * @param string $inner Blocks.
 * @param string $class Extra classes.
 * @return string
 */
function agdemo_grid( string $inner, string $class = '' ): string {
	return agdemo_group(
		$inner,
		array(
			'class'  => trim( 'ag-grid ' . $class ),
			'layout' => array( 'type' => 'default' ),
		)
	);
}

/**
 * AgentGarrison's own AI Q&A block, written the way its save() writes it:
 * a native <details> with no whitespace between the tags, so the Schema
 * module finds it and sends it as FAQPage structured data.
 *
 * @param string $question Question (plain text).
 * @param string $answer   Answer (markup allowed).
 * @return string
 */
function agdemo_qa( string $question, string $answer ): string {
	return '<!-- wp:agentgarrison/qa --><details class="wp-block-agentgarrison-qa agentgarrison-qa"><summary>' . esc_html( $question ) . '</summary><div class="agentgarrison-qa__answer">' . $answer . '</div></details><!-- /wp:agentgarrison/qa -->';
}
