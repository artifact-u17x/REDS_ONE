/* GoogleLogoAndAttribution.js
 * 2025-10-23
 *
 * A custom OpenLayers control to display the Google logo and attribution
 * with responsive behavior for small screens.
 * The attribution is shown on hover of an info button on small screens.
 * On larger screens, the attribution is always visible.
 * The control is positioned in the top-right corner of the map.
 */
import { Control } from 'ol/control.js';

export class GoogleLogoAndAttribution extends Control {
    constructor() {
        const container = document.createElement('div');
        container.className = 'bottom-right-controls';
        container.className = 'absolute bottom-2 left-2 right-2 flex flex-row justify-between items-end gap-2 pointer-events-none';

        // Logo
        const logo = document.createElement('img');
        logo.src = '/GoogleMaps_Logo_WithDarkOutline_1x.png';
        logo.style.cssText = 'pointer-events: auto;';

        // Info button container for hover functionality
        const infoContainer = document.createElement('div');
        infoContainer.className = 'relative pointer-events-auto';

        // Info button
        const infoButton = document.createElement('button');
        infoButton.innerHTML = 'i';
        infoButton.className = 'info-button hidden p-0 font-bold no-underline text-inherit text-center h-[1.375em] w-[1.375em] leading-none bg-white border-0 rounded-sm cursor-pointer';
        infoButton.style.cssText = `
            color: var(--ol-subtle-foreground-color);
        `;

        // Hover tooltip for attribution
        const tooltip = document.createElement('div');
        tooltip.className = 'attribution-tooltip absolute top-1/2 right-full mr-2 -translate-y-1/2 bg-white px-2 py-1 text-[10px] rounded-sm whitespace-nowrap hidden z-[1000] shadow-md';
        infoContainer.appendChild(infoButton);
        infoContainer.appendChild(tooltip);
        container.appendChild(logo);
        container.appendChild(infoContainer);

        super({ element: container });

        // Store references for later use
        this.infoButton = infoButton;
        this.tooltip = tooltip;
        this.originalAttribution = null;

        // Add CSS for responsive behavior
        this.addResponsiveStyles();
        
        // Set up hover events
        this.setupHoverEvents();
        
        // Set up resize listener for responsive behavior
        this.setupResizeListener();
    }

    addResponsiveStyles() {
        // Add styles to head if not already present
        if (!document.getElementById('google-logo-attribution-styles')) {
            const style = document.createElement('style');
            style.id = 'google-logo-attribution-styles';
            style.textContent = `
                /* Show attribution by default, hide info button */
                .ol-attribution {
                    display: block !important;
                }
                .info-button {
                    display: none !important;
                }
                
                /* On small screens: hide attribution, show info button */
                @media (max-width: 640px) {
                    .ol-attribution {
                        display: none !important;
                    }
                    .info-button {
                        display: block !important;
                    }
                }
            `;
            document.head.appendChild(style);
        }
    }

    setupHoverEvents() {
        // Show tooltip on hover
        this.infoButton.addEventListener('mouseenter', () => {
            if (this.originalAttribution && window.innerWidth <= 640) {
                this.tooltip.innerHTML = this.originalAttribution.innerHTML;
                this.tooltip.style.display = 'block';
            }
        });

        // Hide tooltip on mouse leave
        this.infoButton.addEventListener('mouseleave', () => {
            this.tooltip.style.display = 'none';
        });

        // Handle touch devices
        this.infoButton.addEventListener('touchstart', (e) => {
            e.preventDefault();
            if (this.originalAttribution && window.innerWidth <= 640) {
                this.tooltip.innerHTML = this.originalAttribution.innerHTML;
                this.tooltip.style.display = this.tooltip.style.display === 'block' ? 'none' : 'block';
            }
        });

        // Hide tooltip when clicking elsewhere on touch devices
        document.addEventListener('touchstart', (e) => {
            if (!this.infoButton.contains(e.target) && !this.tooltip.contains(e.target)) {
                this.tooltip.style.display = 'none';
            }
        });
    }

    setupResizeListener() {
        // Update tooltip visibility on resize
        window.addEventListener('resize', () => {
            if (window.innerWidth > 640) {
                this.tooltip.style.display = 'none';
            }
        });
    }

    setMap(map) {
        super.setMap(map);
        
        if (map) {
            map.once('postrender', () => {
                // Find and style the original attribution
                this.originalAttribution = document.querySelector('.ol-attribution');
                if (this.originalAttribution) {
                    // Style the original attribution
                    this.originalAttribution.style.cssText = `
                        position: relative;
                        bottom: auto;
                        right: auto;
                        margin: 0;
                        white-space: nowrap;
                        max-width: none;
                        background: white;
                        padding: 2px 2px;
                        font-size: 10px;
                        border-radius: 2px;
                        text-align: right;
                        pointer-events: auto;
                    `;
                    
                    // Hide the collapse button
                    const collapseButton = this.originalAttribution.querySelector('button');
                    if (collapseButton) {
                        collapseButton.style.display = 'none';
                    }
                    
                    // Move attribution to our container
                    this.element.appendChild(this.originalAttribution);
                }
            });
        }
    }
}