<?php
/**
 * Read-only user documentation in the permanent administration shell.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Admin;

use UIBMS\WPInternals\Support\RequestInput;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once dirname( __DIR__ ) . '/Support/class-requestinput.php';

/** Static help only; no diagnostics, storage, network calls or module resources. */
final class DocumentationView {

	/**
	 * Return reviewed content, loaded only when the documentation view is opened.
	 *
	 * @return array
	 */
	public static function sections(): array {
		$sections = array();
		foreach ( array( 'documentation-01.php', 'documentation-02.php', 'documentation-03.php', 'documentation-04.php' ) as $file ) {
			$sections += require __DIR__ . '/Documentation/' . $file;
		}
		return $sections;
	}

	/**
	 * Construct a stable, AJAX-compatible link to a documentation topic.
	 *
	 * @param string $id Topic identifier.
	 * @return string
	 */
	public static function url( string $id ): string {
		return add_query_arg( 'wpi_doc_section', $id, admin_url( 'admin.php?page=wp-internals&wpi_view=documentation' ) );
	}

	/** Display static help to authorized site administrators. */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$sections = self::sections();
		$selected = RequestInput::get( 'wpi_doc_section', '' );
		$selected = is_string( $selected ) ? $selected : '';
		?>
		<section class="wpi-doc-workspace" data-wpi-documentation aria-labelledby="wpi-doc-heading">
			<header class="wpi-doc-header">
				<div><h2 id="wpi-doc-heading"><?php esc_html_e( 'Documentation', 'site-internals' ); ?></h2>
				<p><?php esc_html_e( 'Learn what each feature does, how to use it and how to interpret the results.', 'site-internals' ); ?></p></div>
				<div class="wpi-doc-actions">
					<button type="button" class="button" data-wpi-doc-toggle="expand" hidden><?php esc_html_e( 'Expand all', 'site-internals' ); ?></button>
					<button type="button" class="button" data-wpi-doc-toggle="collapse" hidden><?php esc_html_e( 'Collapse all', 'site-internals' ); ?></button>
				</div>
			</header>
			<div class="wpi-doc-groups">
				<?php foreach ( $sections as $group => $section ) : ?>
					<details class="wpi-doc-group" id="<?php echo esc_attr( 'wpi-doc-group-' . $group ); ?>" <?php echo isset( $section[1][ $selected ] ) ? 'open' : ''; ?>>
						<summary><span aria-hidden="true" class="wpi-doc-caret">&#9656;</span><strong><?php echo esc_html( $section[0] ); ?></strong></summary>
						<div class="wpi-doc-body">
							<?php foreach ( $section[1] as $id => $topic ) : ?>
								<article id="<?php echo esc_attr( 'wpi-doc-' . $id ); ?>" class="wpi-doc-topic"<?php echo $id === $selected ? ' tabindex="-1" data-wpi-doc-selected' : ''; ?>>
									<h3><a href="<?php echo esc_url( self::url( $id ) ); ?>"><?php echo esc_html( $topic[0] ); ?></a></h3>
									<p><?php echo esc_html( $topic[1] ); ?></p>
								</article>
							<?php endforeach; ?>
						</div>
					</details>
				<?php endforeach; ?>
			</div>
		</section>
		<?php
	}
}
