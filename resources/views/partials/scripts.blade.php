{{--
    Shared Alpine behaviours, shipped through @assets.

    Why @assets and not @script: @assets output is injected into <head> on the
    initial page load and, for a lazily-loaded component, is injected and executed
    by Livewire *before* the component HTML is morphed in (dist/livewire.js,
    `payload.intercept` awaits `addAssetsToHeadTagOfPage`). So the factories below
    always exist by the time Alpine evaluates an `x-data` that names them, with no
    `alpine:init` ordering hazard, and Livewire records the asset key in the
    component snapshot, so this is sent once per page and never again.

    Plain `window.*` factories rather than `Alpine.data()` for the same reason:
    `Alpine.data()` registered after Alpine has booted does not apply to elements
    it has already initialised.

    Fixes: A3 (dropdown keyboard/ARIA completeness), A2/A26 (dialog focus trap,
    Escape, focus restore, scroll lock), A24 (popover follows the table's own
    scroll container, not the window), C3 (dropdown menus escape the card's and
    the table's `overflow` clipping via fixed positioning), C10 (RTL placement).
--}}
@assets
    <script>
        (function () {
            'use strict';

            var FOCUSABLE = 'a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])';

            function visibleFocusable(root) {
                if (! root) {
                    return [];
                }

                return Array.prototype.filter.call(
                    root.querySelectorAll(FOCUSABLE),
                    function (el) { return el.offsetWidth > 0 || el.offsetHeight > 0 || el === document.activeElement; },
                );
            }

            /**
             * Menu-button dropdown: fixed-position menu (so no `overflow` ancestor
             * can clip it), roving focus, Home/End, Escape and focus restore.
             */
            window.dtDropdown = function (align) {
                return {
                    open: false,
                    dtAlign: align || 'end',

                    /*
                     * Placement lives in inline styles, and a Livewire re-render morphs
                     * the DOM against server HTML that has none, so ticking a checkbox
                     * in the menu used to reset it to `top: 0` at the page edge. Watch
                     * the style attribute and place the menu again whenever it is open
                     * and has lost its position.
                     */
                    init: function () {
                        var self = this;

                        if (typeof MutationObserver === 'undefined') {
                            return;
                        }

                        new MutationObserver(function () {
                            var menu = self.$refs.dtMenu;

                            if (self.open && menu && ! menu.style.top) {
                                self.dtPlace();
                            }
                        }).observe(this.$el, { attributes: true, attributeFilter: ['style'], subtree: true });
                    },

                    dtToggle: function () {
                        this.open ? this.dtClose() : this.dtShow();
                    },

                    dtShow: function () {
                        var self = this;
                        this.open = true;
                        this.$nextTick(function () {
                            self.dtPlace();
                            var items = visibleFocusable(self.$refs.dtMenu);
                            if (items.length) {
                                items[0].focus();
                            }
                        });
                    },

                    dtClose: function (restoreFocus) {
                        if (! this.open) {
                            return;
                        }

                        this.open = false;

                        if (restoreFocus !== false && this.$refs.dtTrigger) {
                            this.$refs.dtTrigger.focus();
                        }
                    },

                    dtPlace: function () {
                        var trigger = this.$refs.dtTrigger;
                        var menu = this.$refs.dtMenu;

                        if (! trigger || ! menu) {
                            return;
                        }

                        var r = trigger.getBoundingClientRect();
                        var w = menu.offsetWidth || 200;
                        var h = menu.offsetHeight || 0;
                        var flipUp = (r.bottom + h + 8) > window.innerHeight && (r.top - h - 8) > 0;
                        var x = this.dtAlign === 'end' ? (r.right - w) : r.left;

                        menu.style.top = (flipUp ? Math.max(8, r.top - h - 4) : r.bottom + 4) + 'px';
                        menu.style.left = Math.max(8, Math.min(x, window.innerWidth - w - 8)) + 'px';
                    },

                    dtKeydown: function (event) {
                        if (! this.open) {
                            return;
                        }

                        var items = visibleFocusable(this.$refs.dtMenu);

                        if (! items.length) {
                            return;
                        }

                        var i = items.indexOf(document.activeElement);

                        if (event.key === 'ArrowDown') {
                            event.preventDefault();
                            items[(i + 1) % items.length].focus();
                        } else if (event.key === 'ArrowUp') {
                            event.preventDefault();
                            items[(i - 1 + items.length) % items.length].focus();
                        } else if (event.key === 'Home') {
                            event.preventDefault();
                            items[0].focus();
                        } else if (event.key === 'End') {
                            event.preventDefault();
                            items[items.length - 1].focus();
                        } else if (event.key === 'Tab') {
                            this.dtClose(false);
                        }
                    },
                };
            };

            /**
             * Modal dialog: initial focus on the safe control, a real Tab trap,
             * body scroll lock, and focus returned to whatever opened it. The
             * dialogs are rendered server-side only while open, so init/destroy
             * line up with open/close and there is no state to keep in sync.
             */
            window.dtModal = function () {
                return {
                    dtReturnTo: null,

                    init: function () {
                        var self = this;
                        this.dtReturnTo = document.activeElement;
                        document.documentElement.classList.add('dt-modal-open');
                        this.$nextTick(function () { self.dtFocusInitial(); });
                    },

                    destroy: function () {
                        document.documentElement.classList.remove('dt-modal-open');

                        var el = this.dtReturnTo;

                        if (el && document.contains(el) && typeof el.focus === 'function') {
                            window.setTimeout(function () { el.focus(); }, 0);
                        }
                    },

                    dtFocusInitial: function () {
                        var preferred = this.$el.querySelector('[data-dt-autofocus]');
                        var items = visibleFocusable(this.$el);
                        var target = preferred || (items.length ? items[0] : null);

                        if (target) {
                            target.focus();
                        }
                    },

                    dtTrap: function (event) {
                        if (event.key !== 'Tab') {
                            return;
                        }

                        var items = visibleFocusable(this.$el);

                        if (! items.length) {
                            return;
                        }

                        var first = items[0];
                        var last = items[items.length - 1];

                        if (event.shiftKey && document.activeElement === first) {
                            event.preventDefault();
                            last.focus();
                        } else if (! event.shiftKey && document.activeElement === last) {
                            event.preventDefault();
                            first.focus();
                        }
                    },
                };
            };

            /** Column-filter popover: fixed placement, direction-aware, tracks the table's scroller. */
            window.dtPopover = function () {
                return {
                    open: false,
                    top: 0,
                    left: 0,
                    dtScroller: null,
                    dtOnScroll: null,

                    init: function () {
                        var self = this;
                        this.dtScroller = this.$el.closest('.dt-table-responsive');
                        this.dtOnScroll = function () { if (self.open) { self.dtPlace(); } };

                        if (this.dtScroller) {
                            this.dtScroller.addEventListener('scroll', this.dtOnScroll, { passive: true });
                        }
                    },

                    destroy: function () {
                        if (this.dtScroller && this.dtOnScroll) {
                            this.dtScroller.removeEventListener('scroll', this.dtOnScroll);
                        }
                    },

                    dtToggle: function () {
                        var self = this;

                        if (this.open) {
                            this.dtClose();

                            return;
                        }

                        this.open = true;
                        this.$nextTick(function () {
                            self.dtPlace();
                            if (self.$refs.field) {
                                self.$refs.field.focus();
                            }
                        });
                    },

                    dtClose: function (restoreFocus) {
                        if (! this.open) {
                            return;
                        }

                        this.open = false;

                        if (restoreFocus !== false && this.$refs.btn) {
                            this.$refs.btn.focus();
                        }
                    },

                    dtPlace: function () {
                        if (! this.$refs.btn) {
                            return;
                        }

                        var r = this.$refs.btn.getBoundingClientRect();
                        var w = 264;
                        var rtl = window.getComputedStyle(this.$el).direction === 'rtl';
                        var x = rtl ? (r.right - w + 8) : (r.left - 8);

                        this.left = Math.max(8, Math.min(x, window.innerWidth - w - 8));
                        this.top = r.bottom + 8;
                    },
                };
            };
        })();
    </script>
@endassets
