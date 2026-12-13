/**
 * SIGNET — 6-Digit PIN Input Controller & Utilities
 * Supports auto-advance, backspace navigation, paste splitting, and value sync.
 */
(function () {
    'use strict';

    class SignetPinInput {
        constructor(groupElement, options = {}) {
            this.group = typeof groupElement === 'string' ? (document.getElementById(groupElement) || document.querySelector(groupElement)) : groupElement;
            if (!this.group) return;

            this.options = Object.assign({
                onComplete: null,
                onChange: null
            }, options);

            this.boxes = Array.from(this.group.querySelectorAll('.pin-digit-box, .pin-digit-cell'));
            this.hiddenInput = this.group.querySelector('.pin-hidden-value, input[type="hidden"]');

            this.init();
        }

        init() {
            this.boxes.forEach((box, index) => {
                // Input handler
                box.addEventListener('input', (e) => this.handleInput(e, index));

                // Keydown handler (Backspace, Navigation)
                box.addEventListener('keydown', (e) => this.handleKeyDown(e, index));

                // Focus select all
                box.addEventListener('focus', () => box.select());

                // Paste handler
                box.addEventListener('paste', (e) => this.handlePaste(e));
            });
        }

        handleInput(e, index) {
            const box = this.boxes[index];
            const val = box.value.replace(/[^0-9]/g, '');
            box.value = val ? val[val.length - 1] : '';

            if (box.value) {
                box.classList.add('filled');
                if (index < this.boxes.length - 1) {
                    this.boxes[index + 1].focus();
                }
            } else {
                box.classList.remove('filled');
            }

            this.updateValue();
        }

        handleKeyDown(e, index) {
            if (e.key === 'Backspace') {
                const box = this.boxes[index];
                if (!box.value && index > 0) {
                    this.boxes[index - 1].focus();
                    this.boxes[index - 1].value = '';
                    this.boxes[index - 1].classList.remove('filled');
                    this.updateValue();
                } else {
                    box.value = '';
                    box.classList.remove('filled');
                    this.updateValue();
                }
            } else if (e.key === 'ArrowLeft' && index > 0) {
                this.boxes[index - 1].focus();
            } else if (e.key === 'ArrowRight' && index < this.boxes.length - 1) {
                this.boxes[index + 1].focus();
            }
        }

        handlePaste(e) {
            e.preventDefault();
            const pasted = (e.clipboardData || window.clipboardData).getData('text');
            const digits = pasted.replace(/[^0-9]/g, '').slice(0, 6);

            if (!digits) return;

            digits.split('').forEach((d, i) => {
                if (this.boxes[i]) {
                    this.boxes[i].value = d;
                    this.boxes[i].classList.add('filled');
                }
            });

            const focusIndex = Math.min(digits.length, this.boxes.length - 1);
            this.boxes[focusIndex].focus();

            this.updateValue();
        }

        updateValue() {
            const pin = this.boxes.map(b => b.value).join('');
            if (this.hiddenInput) {
                this.hiddenInput.value = pin;
            }

            if (typeof this.options.onChange === 'function') {
                this.options.onChange(pin);
            }

            if (pin.length === 6 && typeof this.options.onComplete === 'function') {
                this.options.onComplete(pin);
            }
        }

        getValue() {
            return this.boxes.map(b => b.value).join('');
        }

        clear() {
            this.boxes.forEach(b => {
                b.value = '';
                b.classList.remove('filled');
            });
            if (this.hiddenInput) {
                this.hiddenInput.value = '';
            }
            if (this.boxes[0]) {
                this.boxes[0].focus();
            }
        }

        focus() {
            const firstEmpty = this.boxes.find(b => !b.value) || this.boxes[0];
            if (firstEmpty) firstEmpty.focus();
        }
    }

    /**
     * Backward compatibility helper function
     */
    function initPinInput(wrapperSelector, hiddenInputId) {
        const wrapper = typeof wrapperSelector === 'string' ? document.querySelector(wrapperSelector) : wrapperSelector;
        if (!wrapper) return null;
        return new SignetPinInput(wrapper, {
            onChange: function(val) {
                const hidden = document.getElementById(hiddenInputId);
                if (hidden) hidden.value = val;
            }
        });
    }

    // Auto-initialize pin inputs
    document.addEventListener('DOMContentLoaded', function () {
        const pinGroups = document.querySelectorAll('[data-pin-input-group], .pin-input-component');
        pinGroups.forEach(group => {
            if (!group._signetPin) {
                group._signetPin = new SignetPinInput(group);
            }
        });
    });

    window.SignetPinInput = SignetPinInput;
    window.initPinInput = initPinInput;
})();
