const normalize = (value) => value
    .normalize('NFD')
    .replace(/\p{Diacritic}/gu, '')
    .toLowerCase()
    .trim()
    .replace(/\s+/g, ' ');

document.addEventListener('DOMContentLoaded', () => {
    const dialog = document.getElementById('dish-picker');
    if (!dialog) {
        return;
    }

    const form = dialog.querySelector('#dish-picker-form');
    const title = dialog.querySelector('[data-dish-picker-title]');
    const search = dialog.querySelector('[data-dish-picker-search]');
    const createButton = dialog.querySelector('[data-dish-picker-create]');
    const createName = dialog.querySelector('[data-dish-picker-create-name]');
    const newGroup = dialog.querySelector('[data-dish-picker-new-group]');
    const newList = dialog.querySelector('[data-dish-picker-new-list]');
    const emptyMessage = dialog.querySelector('[data-dish-picker-empty]');
    const count = dialog.querySelector('[data-dish-picker-count]');
    const submitButton = dialog.querySelector('[data-dish-picker-submit]');
    const groups = [...dialog.querySelectorAll('[data-dish-picker-group]')];
    const options = [...dialog.querySelectorAll('[data-dish-picker-group] [data-dish-picker-option]')];
    const newOptionTemplate = document.getElementById('dish-picker-new-option');
    const labels = document.getElementById('dish-picker-labels').dataset;

    const optionName = (option) => normalize(option.querySelector('input').value);

    const allOptions = () => [...options, ...newList.querySelectorAll('[data-dish-picker-option]')];

    const updateCount = () => {
        const selected = dialog.querySelectorAll('input[name="dishes[]"]:checked:not(:disabled)').length;
        submitButton.disabled = selected === 0;
        count.textContent = selected === 0 ? '' : (selected === 1 ? labels.countOne : labels.countMany.replace('%count%', selected));
    };

    const applyFilter = () => {
        const query = normalize(search.value);

        options.forEach((option) => {
            option.classList.toggle('hidden', query !== '' && !optionName(option).includes(query));
        });
        groups.forEach((group) => {
            group.classList.toggle('hidden', group.querySelectorAll('[data-dish-picker-option]:not(.hidden)').length === 0);
        });

        const exactMatch = allOptions().some((option) => optionName(option) === query);
        createButton.classList.toggle('hidden', query === '' || exactMatch);
        createName.textContent = search.value.trim();

        if (options.length > 0) {
            emptyMessage.classList.toggle('hidden', query === '' || groups.some((group) => !group.classList.contains('hidden')));
        }
    };

    const createDish = () => {
        const name = search.value.trim().replace(/\s+/g, ' ');
        if (name === '') {
            return;
        }

        const option = newOptionTemplate.content.firstElementChild.cloneNode(true);
        option.querySelector('input').value = name;
        option.querySelector('span').textContent = name;
        newList.append(option);
        newGroup.classList.remove('hidden');

        search.value = '';
        applyFilter();
        updateCount();
        search.focus();
    };

    const open = (trigger) => {
        form.elements.date.value = trigger.dataset.date;
        form.elements.time.value = trigger.dataset.time;
        title.textContent = trigger.dataset.title;

        const planned = JSON.parse(trigger.dataset.planned || '[]').map(normalize);
        options.forEach((option) => {
            const input = option.querySelector('input');
            const alreadyPlanned = planned.includes(optionName(option));
            input.checked = alreadyPlanned;
            input.disabled = alreadyPlanned;
            option.title = alreadyPlanned ? labels.alreadyPlanned : '';
        });
        newList.replaceChildren();
        newGroup.classList.add('hidden');
        search.value = '';

        applyFilter();
        updateCount();
        dialog.showModal();
        search.focus();
    };

    document.querySelectorAll('[data-open-dish-picker]').forEach((trigger) => {
        trigger.addEventListener('click', () => open(trigger));
    });

    search.addEventListener('input', applyFilter);
    search.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') {
            return;
        }
        event.preventDefault();

        const visible = options.filter((option) => !option.classList.contains('hidden') && !option.querySelector('input').disabled);
        if (search.value.trim() !== '' && visible.length === 1) {
            visible[0].querySelector('input').checked = true;
            search.value = '';
            applyFilter();
            updateCount();
        } else if (!createButton.classList.contains('hidden')) {
            createDish();
        }
    });

    createButton.addEventListener('click', createDish);
    dialog.addEventListener('change', updateCount);
    dialog.querySelector('[data-dish-picker-close]').addEventListener('click', () => dialog.close());
});
