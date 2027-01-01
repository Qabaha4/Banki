// Less than this is a browser bar coming and going, not a keyboard.
const SMALLEST_KEYBOARD = 120;

// On a phone held sideways less than this is left. Too little for a window, so
// it stays as it is and the browser moves the field into view.
const SMALLEST_ROOM = 200;

const PARTS = ['--seen', '--below', '--middle', '--home'];

/**
 * An on-screen keyboard covers the page without changing its height, so a
 * window at the bottom ends up behind it. While one is open, this tells the
 * windows which part of the screen is left, and the tabs to make room. See
 * DialogContent.vue and BottomBar.vue.
 */
export function followKeyboard(): void {
    const view = window.visualViewport;

    if (!view) {
        return;
    }

    const page = document.documentElement;
    const root = page.style;
    let seen = 0;

    const follow = (): void => {
        // Not window.innerHeight: on an iPhone it sometimes shrinks as well.
        const covered = page.clientHeight - view.height;

        // Zoomed in with two fingers, less is seen without any keyboard.
        if (
            view.scale > 1.01 ||
            covered < SMALLEST_KEYBOARD ||
            view.height < SMALLEST_ROOM
        ) {
            PARTS.forEach((part) => root.removeProperty(part));
            delete page.dataset.keyboard;
            seen = 0;

            return;
        }

        root.setProperty('--seen', `${view.height}px`);
        root.setProperty('--below', `${covered - view.offsetTop}px`);
        root.setProperty('--middle', `${view.offsetTop + view.height / 2}px`);
        root.setProperty('--home', '0px');

        page.dataset.keyboard = 'open';

        if (seen !== view.height) {
            seen = view.height;
            // The window just changed height: keep the field being typed in.
            document
                .querySelector('[data-slot="dialog-content"] :focus')
                ?.scrollIntoView({ block: 'nearest' });
        }
    };

    view.addEventListener('resize', follow);
    view.addEventListener('scroll', follow);
}
