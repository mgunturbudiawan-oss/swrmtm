/** Search filters: time / sort dropdowns apply instantly (through the router). */
export default {
  mount(root) {
    root.querySelectorAll('.js-autosubmit select').forEach((sel) => {
      sel.addEventListener('change', () => {
        // requestSubmit fires the submit event, so the router can handle it without a reload
        if (sel.form.requestSubmit) sel.form.requestSubmit();
        else sel.form.submit();
      });
    });
  },
};
