import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = [
        "select",
        "option",
        "menu",
        "trigger",
        "label"
    ];

    static values = {
        selectedClass: { type: String, default: 'active' },
        open: { type: Boolean, default: false },
    };

    declare readonly selectTarget: HTMLSelectElement | HTMLInputElement;
    declare readonly hasSelectTarget: boolean;
    declare readonly optionTargets: HTMLElement[];
    declare readonly hasOptionTargets: boolean;
    declare readonly menuTarget: HTMLElement;
    declare readonly hasMenuTarget: boolean;
    declare readonly triggerTarget: HTMLElement;
    declare readonly hasTriggerTarget: boolean;
    declare readonly labelTarget: HTMLElement;
    declare readonly hasLabelTarget: boolean;

    declare readonly selectedClassValue: string;
    declare openValue: boolean;

    private boundOnOptionClick: (event: MouseEvent) => void;
    private boundOnSelectChange: (event: Event) => void;
    private boundOnDocumentClick: (event: MouseEvent) => void;
    private boundOnKeyDown: (event: KeyboardEvent) => void;
    private observer: MutationObserver | null = null;

    connect() {
        this.boundOnOptionClick = this.onOptionClick.bind(this);
        this.element.addEventListener('click', this.boundOnOptionClick);

        this.boundOnDocumentClick = this.onDocumentClick.bind(this);
        document.addEventListener('click', this.boundOnDocumentClick);

        this.boundOnKeyDown = this.onKeyDown.bind(this);
        document.addEventListener('keydown', this.boundOnKeyDown);

        this.boundOnSelectChange = this.onSelectChange.bind(this);
        const select = this.selectElement;
        if (select) {
            select.addEventListener('change', this.boundOnSelectChange);
            this.observer = new MutationObserver(() => this.syncFromSelect());
            this.observer.observe(select, { attributes: true, attributeFilter: ['value'] });
        }

        this.syncFromSelect();
        this.updateMenuVisibility(this.openValue);
    }

    disconnect() {
        this.element.removeEventListener('click', this.boundOnOptionClick);
        document.removeEventListener('click', this.boundOnDocumentClick);
        document.removeEventListener('keydown', this.boundOnKeyDown);

        const select = this.selectElement;
        if (select) {
            select.removeEventListener('change', this.boundOnSelectChange);
        }

        this.observer?.disconnect();
        this.observer = null;
    }

    get selectElement(): HTMLSelectElement | HTMLInputElement | null {
        if (this.hasSelectTarget) {
            return this.selectTarget;
        }
        return this.element.querySelector('select, input');
    }

    get menuElement(): HTMLElement | null {
        if (this.hasMenuTarget) {
            return this.menuTarget;
        }
        return this.element.querySelector('ul');
    }

    get triggerElement(): HTMLElement | null {
        if (this.hasTriggerTarget) {
            return this.triggerTarget;
        }
        return this.element.querySelector('button, .fancy-select-toggle');
    }

    get labelElement(): HTMLElement | null {
        if (this.hasLabelTarget) {
            return this.labelTarget;
        }
        return this.element.querySelector('.fancy-select-label');
    }

    get optionElements(): HTMLElement[] {
        if (this.hasOptionTargets && this.optionTargets.length > 0) {
            return this.optionTargets;
        }
        return Array.from(this.element.querySelectorAll<HTMLElement>('[data-select-value]'));
    }

    private updateMenuVisibility(isOpen: boolean) {
        const menu = this.menuElement;
        const trigger = this.triggerElement;

        console.log("updateMenuVisibility", isOpen);

        if (menu) {
            if (isOpen) {
                menu.classList.remove('hidden');
                menu.removeAttribute('hidden');
            } else {
                menu.classList.add('hidden');
                menu.setAttribute('hidden', '');
            }
        }

        if (trigger) {
            trigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        }
    }

    toggle(event?: Event) {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }
        this.openValue = !this.openValue;
        this.updateMenuVisibility(this.openValue);
    }

    open() {
        this.openValue = true;
        this.updateMenuVisibility(this.openValue);
    }

    close() {
        this.openValue = false;
        this.updateMenuVisibility(this.openValue);
    }

    select(event: Event) {
        const target = (event.currentTarget || event.target) as HTMLElement | null;
        if (!target) return;

        const optionEl = target.closest<HTMLElement>('[data-select-value]') || target;
        const value = optionEl.dataset.selectValue ?? optionEl.getAttribute('data-select-value');
        if (value !== null && value !== undefined) {
            this.selectOption(value, true);
            this.close();
        }
    }

    private onOptionClick(event: MouseEvent) {
        const target = event.target as HTMLElement | null;
        if (!target) return;

        const optionEl = target.closest<HTMLElement>('[data-select-value]');
        if (!optionEl || !this.element.contains(optionEl)) return;

        const value = optionEl.dataset.selectValue ?? optionEl.getAttribute('data-select-value');
        if (value !== null && value !== undefined) {
            this.selectOption(value, true);
            this.close();
        }
    }

    private onDocumentClick(event: MouseEvent) {
        if (!this.element.contains(event.target as Node)) {
            this.close();
        }
    }

    private onKeyDown(event: KeyboardEvent) {
        if (event.key === 'Escape' && this.openValue) {
            this.close();
            if (this.triggerElement instanceof HTMLElement) {
                this.triggerElement.focus();
            }
        }
    }

    private onSelectChange(_event: Event) {
        this.syncFromSelect();
    }

    private syncFromSelect() {
        const select = this.selectElement;
        if (!select) return;
        this.selectOption(select.value, false);
    }

    selectOption(value: string, updateSelect = true) {
        const options = this.optionElements;
        const selectedClass = this.selectedClassValue || 'active';
        let selectedOptionEl: HTMLElement | null = null;

        options.forEach((opt) => {
            const optValue = opt.dataset.selectValue ?? opt.getAttribute('data-select-value');
            if (optValue === value) {
                opt.classList.add(selectedClass);
                opt.setAttribute('aria-selected', 'true');
                selectedOptionEl = opt;
            } else {
                opt.classList.remove(selectedClass);
                opt.setAttribute('aria-selected', 'false');
            }
        });

        if (selectedOptionEl && this.labelElement) {
            const labelText = (selectedOptionEl as HTMLElement).textContent?.trim() || value;
            this.labelElement.textContent = labelText;
            const extraClasses = Array.from((selectedOptionEl as HTMLElement).classList).filter(
                (c) => c !== selectedClass && c !== 'fancy-select-option'
            );
            this.labelElement.className = ['fancy-select-label', ...extraClasses].join(' ');
        }

        if (updateSelect) {
            const select = this.selectElement;
            if (select) {
                select.value = value;
                if (select instanceof HTMLSelectElement) {
                    Array.from(select.options).forEach((opt) => {
                        opt.selected = opt.value === value;
                    });
                }

                select.dispatchEvent(new Event('change', { bubbles: true }));
                select.dispatchEvent(new Event('input', { bubbles: true }));
            }

            this.dispatch('change', {
                detail: { value },
                bubbles: true,
            });
        }
    }
}
