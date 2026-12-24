import type { RefObject } from 'react';
import { useLayoutEffect, useRef } from 'react';

const GAP = 4;
const PREFERRED_HEIGHT = 288;

function place(anchor: HTMLElement, popover: HTMLElement) {
    const { top, bottom, left, width } = anchor.getBoundingClientRect();
    const viewport = window.visualViewport;
    const visibleBottom = viewport
        ? viewport.offsetTop + viewport.height
        : window.innerHeight;
    const below = visibleBottom - bottom - 2 * GAP;
    const above = top - 2 * GAP;
    const opensUp = below < PREFERRED_HEIGHT && above > below;

    Object.assign(popover.style, {
        inset: 'auto',
        left: `${left}px`,
        width: `${width}px`,
        maxHeight: `${Math.min(PREFERRED_HEIGHT, opensUp ? above : below)}px`,
        top: opensUp ? 'auto' : `${bottom + GAP}px`,
        bottom: opensUp ? `${window.innerHeight - top + GAP}px` : 'auto',
    });
}

/**
 * Shows an element with popover="manual" next to its anchor while it is mounted. The browser draws it
 * above everything else, so a scrolling dialog cannot cut it off.
 */
export function useAnchoredPopover(
    anchor: RefObject<HTMLElement | null>,
    isOpen: boolean,
): RefObject<HTMLDivElement | null> {
    const popover = useRef<HTMLDivElement>(null);

    useLayoutEffect(() => {
        const anchorElement = anchor.current;
        const popoverElement = popover.current;

        if (!isOpen || !anchorElement || !popoverElement) {
            return;
        }

        const update = () => place(anchorElement, popoverElement);
        const viewport = window.visualViewport;

        popoverElement.showPopover();
        update();
        window.addEventListener('scroll', update, true);
        window.addEventListener('resize', update);
        viewport?.addEventListener('resize', update);

        return () => {
            window.removeEventListener('scroll', update, true);
            window.removeEventListener('resize', update);
            viewport?.removeEventListener('resize', update);
        };
    }, [anchor, isOpen]);

    return popover;
}
