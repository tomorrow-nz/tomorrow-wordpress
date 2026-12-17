const config = window.tomorrowOrderPosts
const list = jQuery('#the-list')

const ROWS = '> tr[id^="post-"]'
const DOTS = '<svg width="10" height="16" viewBox="0 0 10 16" fill="currentColor" aria-hidden="true"><circle cx="2" cy="2" r="1.5"/><circle cx="8" cy="2" r="1.5"/><circle cx="2" cy="8" r="1.5"/><circle cx="8" cy="8" r="1.5"/><circle cx="2" cy="14" r="1.5"/><circle cx="8" cy="14" r="1.5"/></svg>'
const SAVE_DELAY = 600
const SAVED_FOR = 1200

let saving

/** Grip handle shown at the start of each row's title cell */
const addGrip = row => {
	const cell = row.querySelector('.column-primary')

	if (!cell || cell.querySelector('.tomorrow-grip')) {
		return
	}

	const title = cell.querySelector('.row-title')?.textContent.trim() || 'this row'
	const grip = document.createElement('button')

	grip.type = 'button'
	grip.className = 'tomorrow-grip'
	grip.innerHTML = DOTS
	grip.setAttribute('aria-label', `Move ${title}. Drag it, or press the up and down arrow keys.`)

	cell.prepend(grip)
}

const addGrips = () => list.find(ROWS).each((index, row) => addGrip(row))

/** Saving the order to OrderPosts::save, and showing that it took */
const rowIds = () => list.find(ROWS).map((index, row) => row.id.replace('post-', '')).get()

const showSaved = row => {
	row.classList.add('tomorrow-saved')
	setTimeout(() => row.classList.remove('tomorrow-saved'), SAVED_FOR)

	window.wp?.a11y?.speak('Order saved.')
}

const saveOrder = row => {
	const body = new URLSearchParams({ action: config.action, _ajax_nonce: config.nonce })

	rowIds().forEach(id => body.append('posts[]', id))

	fetch(config.url, { method: 'POST', body })
		.then(response => response.json())
		.then(result => result.success || Promise.reject())
		.then(() => showSaved(row))
		.catch(() => window.location.reload())
}

const saveSoon = row => {
	clearTimeout(saving)

	saving = setTimeout(() => saveOrder(row), SAVE_DELAY)
}

/** Dragging a row by its grip, and moving it with the arrow keys */
/** A row lifted out of the table loses its column widths, so pin them while it is dragged */
const holdWidths = (event, row) => {
	row.children().each((index, cell) => jQuery(cell).width(jQuery(cell).width()))

	return row
}

/** The drop slot is one cell wide: a cell per column would also draw the columns hidden in Screen Options */
const startDrag = (event, dragged) => {
	const columns = dragged.item.children(':visible').length

	dragged.placeholder.html(`<td colspan="${columns}"></td>`).height(dragged.item.outerHeight())
	document.body.classList.add('tomorrow-dragging')
}

const endDrag = (event, dragged) => {
	dragged.item.children().css('width', '')
	document.body.classList.remove('tomorrow-dragging')
}

const nudge = event => {
	const row = jQuery(event.currentTarget).closest('tr')
	const above = row.prevAll('tr[id^="post-"]').first()
	const below = row.nextAll('tr[id^="post-"]').first()
	const moves = { ArrowUp: () => row.insertBefore(above), ArrowDown: () => row.insertAfter(below) }
	const target = { ArrowUp: above, ArrowDown: below }[event.key]

	if (!target) {
		return
	}

	event.preventDefault()

	if (!target.length) {
		return
	}

	moves[event.key]()
	event.currentTarget.focus()
	saveSoon(row[0])
}

addGrips()

list.on('mouseenter focusin', ROWS, event => addGrip(event.currentTarget))
list.on('mousedown', '.tomorrow-grip', event => event.currentTarget.focus())
list.on('keydown', '.tomorrow-grip', nudge)

list.sortable({
	items: ROWS,
	handle: '.tomorrow-grip',
	cancel: '',
	axis: 'y',
	distance: 4,
	tolerance: 'pointer',
	placeholder: 'tomorrow-drop',
	forcePlaceholderSize: true,
	helper: holdWidths,
	start: startDrag,
	stop: endDrag,
	update: (event, dragged) => saveOrder(dragged.item[0]),
})
