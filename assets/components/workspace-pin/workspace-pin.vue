<script>
import DsButton from '@wexample/symfony-design-system/components/button/button.vue';

const DOMAIN = 'WexampleSymfonyWorkspaceBundle.components.workspace-pin.workspace-pin::';

// What holds a widget to what it shows, whatever is picked elsewhere on the
// board: held down, kept with the zone (`config.pinned`). The widget gives what
// it was handed, and answers no event while it is pinned. Alone, there is no
// elsewhere: nothing drawn.
export default {
  template: '#vue-template-wexample-symfony-workspace-bundle-components-workspace-pin-workspace-pin',

  components: {
    DsButton
  },

  props: {
    zoneId: {
      type: String,
      required: true
    },
    config: {
      type: Object,
      default: () => ({})
    },
    workspace: {
      type: Object,
      required: true
    },
    alone: {
      type: Boolean,
      default: false
    }
  },

  computed: {
    pinned() {
      return Boolean(this.config.pinned);
    },

    label() {
      return this.trans(`${DOMAIN}${this.pinned ? 'unpin' : 'pin'}`);
    }
  },

  methods: {
    toggle() {
      this.workspace.updateConfig(this.zoneId, { ...this.config, pinned: !this.pinned });
    }
  }
};
</script>
