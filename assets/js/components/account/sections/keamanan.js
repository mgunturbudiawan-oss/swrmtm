/** Account section "keamanan": show / hide password buttons. The section is a fragment, so its container is the scope. */
import { passwordToggles } from '../../../lib/member.js';

export default {
  mount(el) {
    return passwordToggles(el.parentElement || el);
  },
};
