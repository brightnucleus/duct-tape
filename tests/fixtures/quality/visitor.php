<?php
/**
 * Greeting for a visitor.
 *
 * @package Example
 */

namespace Example;

/**
 * Escape the greeting for HTML.
 *
 * @param string $name Visitor name.
 * @return string
 */
function greeting( string $name ): string {
	return esc_html( 'Hi ' . $name );
}
