/** Homepage sidebar: the inner .side-sticky column sticks while scrolling. */
import { stickySidebar } from '../../lib/sticky.js';

export default {
  mount(el) {
    return stickySidebar(el.querySelector('.side-sticky'));
  },
};
