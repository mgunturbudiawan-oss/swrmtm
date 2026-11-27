/** Article / archive sidebar: sticks while scrolling. */
import { stickySidebar } from '../../lib/sticky.js';

export default {
  mount(el) {
    return stickySidebar(el);
  },
};
