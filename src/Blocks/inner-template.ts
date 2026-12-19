/**
 * Inner block templates across WordPress versions.
 *
 * @package
 * @since   1.2.0
 */

/**
 * The `template` prop for inner blocks, only where WordPress needs it.
 *
 * WordPress 7.2 reads the template from the block type settings and deprecates
 * the prop; earlier versions read only the prop.
 *
 * @param template Block template, also declared on the block type.
 * @return The template, or undefined on WordPress 7.2 and later.
 */
export function innerTemplate< T >( template: T ): T | undefined {
	return ( window as Window & { aegisTypeTemplates?: boolean } )
		.aegisTypeTemplates
		? undefined
		: template;
}
