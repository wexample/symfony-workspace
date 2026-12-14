<script>
import DsEmpty from '@wexample/symfony-design-system/components/empty/empty.vue';
import Spinner from '@wexample/symfony-design-system/components/spinner/spinner.vue';

// What a widget shows in place of what it shows when it cannot show it yet,
// or at all — every widget alike, Syrtis's and the others: waiting, the
// design system's spinner at a size of its scale in the middle of the
// widget, its frame kept so the zone does not jump when the content comes
// (`loading`, named by `label`); nothing to show or a failure, said where
// the content would stand (`message`, the design system's empty).
export default {
  template: '#vue-template-wexample-symfony-workspace-bundle-components-workspace-widget-state-workspace-widget-state',

  components: {
    DsEmpty,
    Spinner
  },

  props: {
    loading: {
      type: Boolean,
      default: false
    },
    // What the spinner says to whoever cannot see it.
    label: {
      type: String,
      default: ''
    },
    message: {
      type: String,
      default: ''
    }
  }
};
</script>
