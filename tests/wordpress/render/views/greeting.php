<?php
// Shortcode::render_view merges inner content into the first numeric slot.
printf('<p class="%s">%s</p>', esc_attr($context['tone']), esc_html($context[0]));
