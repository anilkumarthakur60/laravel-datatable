import { h } from 'vue'
import DefaultTheme from 'vitepress/theme'
import { withBase } from 'vitepress'
import './custom.css'

export default {
  extends: DefaultTheme,
  Layout: () =>
    h(DefaultTheme.Layout, null, {
      // Product screenshot directly under the hero, before the feature grid.
      'home-hero-after': () =>
        h('div', { class: 'dt-home-shot' }, [
          h('img', {
            src: withBase('/screenshot.png'),
            alt: 'DataTable for Laravel: avatars, badges, progress bars, bulk selection, search, filters and row actions',
            loading: 'lazy',
          }),
        ]),
    }),
}
