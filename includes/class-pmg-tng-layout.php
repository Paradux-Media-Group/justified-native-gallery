<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PMG_TNG_Layout {
	private $attr;
	private $instance;
	private $float;

	public function __construct( $attr, $instance ) {
		$this->attr = $attr;
		$this->instance = absint( $instance );
		$this->float = is_rtl() ? 'right' : 'left';
	}

	public function render( $attachments, $type = 'rectangular' ) {
		$type = 'rectangle' === $type ? 'rectangular' : $type;
		if ( 'square' === $type || 'circle' === $type ) {
			return $this->render_square_or_circle( $attachments, $type );
		}
		return $this->render_rectangular( $attachments );
	}

	private function render_rectangular( $attachments ) {
		$grouper = new PMG_TNG_Grouper( $attachments );
		PMG_TNG_Shape::reset_last_shape();

		$output = $this->gallery_container( 'rectangular' );
		foreach ( $grouper->grouped_images as $row ) {
			$output .= '<div class="pmg-gallery-row" style="' . esc_attr( 'width: ' . $row->width . 'px; height: ' . max( 1, $row->height ) . 'px;' ) . '">';
			foreach ( $row->groups as $group ) {
				$count = count( $group->images );
				$output .= '<div class="pmg-gallery-group pmg-images-' . esc_attr( $count ) . '" style="' . esc_attr( 'width: ' . $group->width . 'px; height: ' . $group->height . 'px;' ) . '">';
				foreach ( $group->images as $image ) {
					$size_class = ( $image->width < 250 ) ? 'pmg-tiled-gallery-item-small' : 'pmg-tiled-gallery-item-large';
					$output .= $this->image_item( $image, $size_class, $image->width, $image->height );
				}
				$output .= '</div>';
			}
			$output .= '</div>';
		}
		$output .= '</div>';
		return $output;
	}

	private function render_square_or_circle( $attachments, $type ) {
		$content_width  = self::get_layout_width();
		$images_per_row = 3;
		$margin         = 2;
		$margin_space   = ( $images_per_row * $margin ) * 2;
		$size           = max( 1, floor( ( $content_width - $margin_space ) / $images_per_row ) );
		$remainder      = count( $attachments ) % $images_per_row;
		$remainder_size = $size;

		if ( $remainder > 0 ) {
			$remainder_space = ( $remainder * $margin ) * 2;
			$remainder_size  = max( 1, ceil( ( $content_width - $remainder_space - $margin ) / $remainder ) );
		}

		$output = $this->gallery_container( $type );
		$c = 1;
		foreach ( $attachments as $image ) {
			$img_size = ( $remainder > 0 && $c <= $remainder ) ? $remainder_size : $size;
			$output .= $this->image_item( $image, 'pmg-tiled-gallery-item-square', $img_size, $img_size );
			$c++;
		}
		$output .= '</div>';
		return $output;
	}

	private function image_item( $image, $size_class, $width, $height ) {
		$attachment_id = absint( $image->ID );
		$full = wp_get_attachment_image_src( $attachment_id, 'full' );
		if ( ! $full ) {
			return '';
		}
		$link = $this->get_attachment_link( $attachment_id, $full[0] );
		$alt = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
		$title = get_the_title( $attachment_id );
		$caption = wp_get_attachment_caption( $attachment_id );

		$natural_width  = ! empty( $full[1] ) ? absint( $full[1] ) : absint( $width );
		$natural_height = ! empty( $full[2] ) ? absint( $full[2] ) : absint( $height );
		$caption_text   = $caption ? wp_strip_all_tags( $caption ) : '';

		$item  = '<div class="pmg-tiled-gallery-item ' . esc_attr( $size_class ) . '">';
		$item .= '<a href="' . esc_url( $link ) . '" data-pmg-gallery-link data-pmg-full-url="' . esc_url( $full[0] ) . '" data-pmg-title="' . esc_attr( $title ) . '" data-pmg-caption="' . esc_attr( $caption_text ) . '" data-pswp-width="' . esc_attr( $natural_width ) . '" data-pswp-height="' . esc_attr( $natural_height ) . '">';

		$item .= '<img src="' . esc_url( $full[0] ) . '" width="' . esc_attr( $width ) . '" height="' . esc_attr( $height ) . '" alt="' . esc_attr( $alt ) . '" title="' . esc_attr( $title ) . '" loading="lazy" decoding="async" data-pmg-natural-width="' . esc_attr( $natural_width ) . '" data-pmg-natural-height="' . esc_attr( $natural_height ) . '" style="' . esc_attr( 'width:' . absint( $width ) . 'px;height:' . absint( $height ) . 'px;' ) . '" />';
		$item .= '</a>';
		if ( $caption ) {
			$item .= '<div class="pmg-tiled-gallery-caption">' . esc_html( wp_strip_all_tags( $caption ) ) . '</div>';
		}
		$item .= '</div>';
		return $item;
	}

	private function get_attachment_link( $attachment_id, $full_url ) {
		$link = isset( $this->attr['link'] ) ? sanitize_key( $this->attr['link'] ) : '';
		if ( 'file' === $link ) {
			return $full_url;
		}
		if ( 'none' === $link ) {
			return $full_url;
		}
		return get_attachment_link( $attachment_id );
	}

	private function gallery_container( $type ) {
		$classes = 'pmg-tiled-gallery pmg-tiled-gallery--classic pmg-type-' . sanitize_html_class( $type );
		return '<div id="pmg-tiled-gallery-' . esc_attr( $this->instance ) . '" class="' . esc_attr( $classes ) . '" data-pmg-tiled-native data-original-width="' . esc_attr( self::get_layout_width() ) . '">';
	}

	public static function get_layout_width() {
		/*
		 * Use a generous virtual canvas instead of the theme content width.
		 * Front-end JavaScript scales each row to the actual available container
		 * width, while optional upscale caps can protect small source images.
		 */
		$width = 1200;
		return (int) apply_filters( 'pmg_tiled_gallery_layout_width', $width );
	}
}

class PMG_TNG_Shape {
	public static $shapes_used = array();
	public $images = array();
	public $images_left = 0;
	public $shape = array();

	public function __construct( $images ) {
		$this->images = array_values( $images );
		$this->images_left = count( $images );
	}

	public function sum_ratios( $number_of_images = 3 ) {
		return array_sum( array_slice( wp_list_pluck( $this->images, 'ratio' ), 0, $number_of_images ) );
	}

	public function ratio_at( $index ) {
		return isset( $this->images[ $index ]->ratio ) ? (float) $this->images[ $index ]->ratio : 1;
	}

	public function next_images_are_symmetric() {
		return $this->images_left > 2 && $this->ratio_at( 0 ) === $this->ratio_at( 2 );
	}

	public function is_not_as_previous( $n = 1 ) {
		return ! in_array( get_class( $this ), array_slice( self::$shapes_used, -absint( $n ) ), true );
	}

	public function is_wide_theme() {
		return PMG_TNG_Layout::get_layout_width() > 1000;
	}

	public static function set_last_shape( $last_shape ) {
		self::$shapes_used[] = $last_shape;
	}

	public static function reset_last_shape() {
		self::$shapes_used = array();
	}
}

final class PMG_TNG_Three extends PMG_TNG_Shape { public $shape = array( 1, 1, 1 ); public function is_possible() { $ratio = $this->sum_ratios( 3 ); return $this->images_left > 2 && $this->is_not_as_previous() && ( ( $ratio < 2.5 ) || ( $ratio < 5 && $this->next_images_are_symmetric() ) || $this->is_wide_theme() ); } }
final class PMG_TNG_Four extends PMG_TNG_Shape { public $shape = array( 1, 1, 1, 1 ); public function is_possible() { return $this->images_left >= 4 && $this->is_not_as_previous() && $this->sum_ratios( 4 ) < 3.5 && ( 4 === $this->images_left || ( 8 !== $this->images_left && $this->images_left > 5 ) ); } }
final class PMG_TNG_Five extends PMG_TNG_Shape { public $shape = array( 1, 1, 1, 1, 1 ); public function is_possible() { return $this->images_left >= 5 && $this->is_wide_theme() && $this->is_not_as_previous() && $this->sum_ratios( 5 ) < 5 && ( 5 === $this->images_left || ( 10 !== $this->images_left && $this->images_left > 6 ) ); } }
final class PMG_TNG_Two_One extends PMG_TNG_Shape { public $shape = array( 2, 1 ); public function is_possible() { return $this->images_left >= 3 && $this->is_not_as_previous( 3 ) && $this->ratio_at( 2 ) < 1.6 && $this->ratio_at( 0 ) >= 0.9 && $this->ratio_at( 1 ) >= 0.9; } }
final class PMG_TNG_One_Two extends PMG_TNG_Shape { public $shape = array( 1, 2 ); public function is_possible() { return $this->images_left >= 3 && $this->is_not_as_previous( 3 ) && $this->ratio_at( 0 ) < 1.6 && $this->ratio_at( 1 ) >= 0.9 && $this->ratio_at( 2 ) >= 0.9; } }
final class PMG_TNG_One_Two_Two extends PMG_TNG_Shape { public $shape = array( 1, 2, 2 ); public function is_possible() { return $this->images_left >= 5 && 6 !== $this->images_left && $this->is_not_as_previous() && $this->ratio_at( 0 ) < 0.85 && $this->ratio_at( 1 ) >= 0.8 && $this->ratio_at( 2 ) >= 0.8 && $this->ratio_at( 3 ) >= 0.8 && $this->ratio_at( 4 ) >= 0.8; } }
final class PMG_TNG_One_Two_One extends PMG_TNG_Shape { public $shape = array( 1, 2, 1 ); public function is_possible() { return $this->images_left >= 4 && 6 !== $this->images_left && $this->is_not_as_previous() && $this->ratio_at( 0 ) < 0.85 && $this->ratio_at( 1 ) >= 0.8 && $this->ratio_at( 2 ) >= 0.8 && $this->ratio_at( 3 ) >= 0.8; } }
final class PMG_TNG_Symmetric_Row extends PMG_TNG_Shape { public $shape = array( 1, 2, 1 ); public function is_possible() { return $this->images_left >= 4 && 5 !== $this->images_left && $this->is_not_as_previous() && $this->ratio_at( 0 ) < 0.8 && $this->ratio_at( 0 ) === $this->ratio_at( 3 ); } }

final class PMG_TNG_Grouper {
	public $margin = 10;
	public $margin_x = 10;
	public $margin_y = 10;
	public $images = array();
	public $grouped_images = array();

	public function __construct( $attachments ) {
		$content_width = PMG_TNG_Layout::get_layout_width();
		$this->margin_x = max( 0, min( 50, (int) PMG_TNG_Admin::get_option( 'horizontal_gap', 10 ) ) );
		$this->margin_y = max( 0, min( 50, (int) PMG_TNG_Admin::get_option( 'vertical_gap', 10 ) ) );
		$this->margin = $this->margin_x;
		$this->images = $this->get_images_with_sizes( $attachments );
		$this->grouped_images = $this->get_grouped_images();
		$this->apply_content_width( $content_width - 5 );
	}

	public function get_current_row_size() {
		$images_left = count( $this->images );
		if ( $images_left < 3 ) {
			return array_fill( 0, $images_left, 1 );
		}
		foreach ( array( 'One_Two_Two', 'One_Two_One', 'One_Two', 'Five', 'Four', 'Three', 'Two_One', 'Symmetric_Row' ) as $shape_name ) {
			$class_name = 'PMG_TNG_' . $shape_name;
			$shape = new $class_name( $this->images );
			if ( $shape->is_possible() ) {
				PMG_TNG_Shape::set_last_shape( $class_name );
				return $shape->shape;
			}
		}
		PMG_TNG_Shape::set_last_shape( 'Two' );
		return array( 1, 1 );
	}

	public function get_images_with_sizes( $attachments ) {
		$images = array();
		foreach ( $attachments as $image ) {
			$meta = wp_get_attachment_metadata( $image->ID );
			$image->width_orig = ! empty( $meta['width'] ) ? (int) $meta['width'] : 1;
			$image->height_orig = ! empty( $meta['height'] ) ? (int) $meta['height'] : 1;
			$image->ratio = $image->height_orig > 0 ? $image->width_orig / $image->height_orig : 1;
			$images[] = $image;
		}
		return $images;
	}

	public function read_row() {
		$vector = $this->get_current_row_size();
		$row = array();
		foreach ( $vector as $group_size ) {
			$row[] = new PMG_TNG_Group( array_splice( $this->images, 0, $group_size ) );
		}
		return $row;
	}

	public function get_grouped_images() {
		$grouped = array();
		while ( ! empty( $this->images ) ) {
			$grouped[] = new PMG_TNG_Row( $this->read_row() );
		}
		return $grouped;
	}

	public function apply_content_width( $width ) {
		foreach ( $this->grouped_images as $row ) {
			$row->width = $width;
			$row->raw_height = 1 / $row->ratio * ( $width - $this->margin_x * ( count( $row->groups ) - $row->weighted_ratio ) );
			$row->height = round( $row->raw_height );
			$this->calculate_group_sizes( $row );
		}
	}

	public function calculate_group_sizes( $row ) {
		$group_widths = array();
		foreach ( $row->groups as $group ) {
			$group->height = $row->height;
			$group->raw_width = ( $row->raw_height - $this->margin_y * count( $group->images ) ) * $group->ratio + $this->margin_x;
			$group_widths[] = $group->raw_width;
		}
		$rounded = PMG_TNG_Rounding::get_rounded_constrained_array( $group_widths, $row->width );
		foreach ( $row->groups as $group ) {
			$group->width = array_shift( $rounded );
			$this->calculate_image_sizes( $group );
		}
	}

	public function calculate_image_sizes( $group ) {
		$image_heights = array();
		foreach ( $group->images as $image ) {
			$image->width = $group->width - $this->margin_x;
			$image->raw_height = ( $group->raw_width - $this->margin_x ) / $image->ratio;
			$image_heights[] = $image->raw_height;
		}
		$height_sum = $group->height - count( $image_heights ) * $this->margin_y;
		$rounded = PMG_TNG_Rounding::get_rounded_constrained_array( $image_heights, $height_sum );
		foreach ( $group->images as $image ) {
			$image->height = array_shift( $rounded );
		}
	}
}

final class PMG_TNG_Row {
	public $groups;
	public $ratio;
	public $weighted_ratio;
	public $width;
	public $height;
	public $raw_height;
	public function __construct( $groups ) { $this->groups = $groups; $this->ratio = $this->get_ratio(); $this->weighted_ratio = $this->get_weighted_ratio(); }
	public function get_ratio() { $ratio = 0; foreach ( $this->groups as $group ) { $ratio += $group->ratio; } return $ratio > 0 ? $ratio : 1; }
	public function get_weighted_ratio() { $weighted = 0; foreach ( $this->groups as $group ) { $weighted += $group->ratio * count( $group->images ); } return $weighted > 0 ? $weighted : 1; }
}

final class PMG_TNG_Group {
	public $images;
	public $ratio;
	public $width;
	public $height;
	public $raw_width;
	public function __construct( $images ) { $this->images = $images; $this->ratio = $this->get_ratio(); }
	public function get_ratio() { $ratio = 0; foreach ( $this->images as $image ) { if ( ! empty( $image->ratio ) ) { $ratio += 1 / $image->ratio; } } return $ratio > 0 ? 1 / $ratio : 1; }
}
