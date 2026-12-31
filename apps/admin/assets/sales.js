document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('sale-lines');
    const lineTemplate = document.getElementById('sale-line-template');
    const allocationTemplate = document.getElementById('allocation-template');

    if (!container || !lineTemplate || !allocationTemplate) {
        return;
    }

    let nextLineIndex = 0;

    const updateLine = (line) => {
        const productSelect = line.querySelector('[data-product-select]');
        const productId = productSelect.value;
        const selectedOption = productSelect.selectedOptions[0];
        const priceDisplay = line.querySelector('[data-price-display]');
        priceDisplay.textContent = selectedOption?.dataset.price ?? 'Selecciona un producto';

        line.querySelectorAll('[data-lot-select]').forEach((lotSelect) => {
            const previousValue = lotSelect.value;
            Array.from(lotSelect.options).forEach((option) => {
                if (!option.value) {
                    return;
                }
                const unavailable = Number(option.dataset.available) < 1;
                const wrongProduct = option.dataset.productId !== productId;
                option.hidden = unavailable || wrongProduct;
                option.disabled = unavailable || wrongProduct;
            });
            if (previousValue && lotSelect.selectedOptions[0]?.disabled) {
                lotSelect.value = '';
            }
        });
    };

    const addAllocation = (line) => {
        const fragment = document.importNode(allocationTemplate.content, true);
        const row = fragment.querySelector('[data-allocation-row]');
        const lineIndex = line.dataset.lineIndex;
        const allocationIndex = line.dataset.nextAllocationIndex;
        line.dataset.nextAllocationIndex = String(Number(allocationIndex) + 1);
        row.querySelector('[data-lot-select]').name = `lines[${lineIndex}][allocations][${allocationIndex}][lot_id]`;
        row.querySelector('[data-allocation-quantity]').name = `lines[${lineIndex}][allocations][${allocationIndex}][quantity]`;
        line.querySelector('[data-allocations]').append(fragment);
        updateLine(line);
    };

    const addLine = () => {
        const fragment = document.importNode(lineTemplate.content, true);
        const line = fragment.querySelector('[data-sale-line]');
        const lineIndex = String(nextLineIndex++);
        line.dataset.lineIndex = lineIndex;
        line.dataset.nextAllocationIndex = '0';
        line.querySelector('[data-line-number]').textContent = String(Number(lineIndex) + 1);
        line.querySelector('[data-product-select]').name = `lines[${lineIndex}][product_id]`;
        line.querySelector('[data-line-quantity]').name = `lines[${lineIndex}][quantity]`;
        container.append(fragment);
        addAllocation(line);
    };

    document.getElementById('add-sale-line').addEventListener('click', addLine);
    container.addEventListener('change', (event) => {
        const line = event.target.closest('[data-sale-line]');
        if (line && event.target.matches('[data-product-select]')) {
            updateLine(line);
        }
    });
    container.addEventListener('click', (event) => {
        const line = event.target.closest('[data-sale-line]');
        if (!line) {
            return;
        }

        if (event.target.matches('[data-add-allocation]')) {
            addAllocation(line);
        } else if (event.target.matches('[data-remove-allocation]')) {
            const allocationRows = line.querySelectorAll('[data-allocation-row]');
            if (allocationRows.length > 1) {
                event.target.closest('[data-allocation-row]').remove();
            }
        } else if (event.target.matches('[data-remove-line]')) {
            if (container.querySelectorAll('[data-sale-line]').length > 1) {
                line.remove();
            }
        }
    });

    addLine();
});