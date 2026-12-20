const ENTERING = 'is-entering'
const CURRENT = 'is-current'
const ARRIVED_AFTER = 2400
const COUNT_FOR = 900
const STEPS = { ArrowLeft: -1, ArrowRight: 1 }
const MENU_STEPS = { ArrowUp: -1, ArrowDown: 1 }
const HALFWAY = 50
const CHART_CONTRAST = 3
const MIX_STEPS = 10

const row = document.querySelector('.tomorrow-overview-row')
const overview = row?.querySelector('.tomorrow-overview')
const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches

/** The box is printed above the page; ahead of the dashboard's columns it is as wide as all of them */
const moveAboveColumns = () => {
	document.getElementById('dashboard-widgets')?.prepend(row)
}

/** The dark section wears the admin menu's colours, whichever colour scheme the person uses: its ground, its text, and its highlight for the charts */

const channels = colour => colour.match(/[\d.]+/g).slice(0, 3).map(Number)

const luminance = colour => {
	const [red, green, blue] = colour.map(channel => {
		const share = channel / 255

		return share <= 0.03928 ? share / 12.92 : Math.pow((share + 0.055) / 1.055, 2.4)
	})

	return 0.2126 * red + 0.7152 * green + 0.0722 * blue
}

const contrast = (one, other) => {
	const [lighter, darker] = [luminance(one), luminance(other)].sort((a, b) => b - a)

	return (lighter + 0.05) / (darker + 0.05)
}

const mix = (from, to, share) => from.map((channel, index) => Math.round(channel + (to[index] - channel) * share))

/** A highlight too close to its own menu's ground is moved towards the menu's text until a chart drawn in it can be read */
const readableOn = (ground, colour, text) => {
	const shares = Array.from({ length: MIX_STEPS + 1 }, (_, step) => step / MIX_STEPS)
	const mixes = shares.map(share => mix(colour, text, share))

	return mixes.find(mixed => contrast(mixed, ground) >= CHART_CONTRAST) ?? text
}

const matchAdminMenu = () => {
	const menu = document.getElementById('adminmenuback')
	const link = document.querySelector('#adminmenu li:not(.current, .wp-has-current-submenu) > a.menu-top')
	const current = document.querySelector('#adminmenu li.current > a.menu-top, #adminmenu a.wp-has-current-submenu')

	if (!menu || !link || !current) {
		return
	}

	const ground = getComputedStyle(menu).backgroundColor
	const text = getComputedStyle(link).color
	const highlight = getComputedStyle(current).backgroundColor

	overview.style.setProperty('--night', ground)
	overview.style.setProperty('--night-text', text)
	overview.style.setProperty('--accent', highlight)
	overview.style.setProperty('--series', `rgb(${readableOn(channels(ground), channels(highlight), channels(text)).join(' ')})`)
}

/** Arriving once: headline numbers count up, then the class goes so reopening the box replays nothing */

const countUp = number => {
	const target = Number(number.dataset.count)
	const shown = number.textContent
	const format = new Intl.NumberFormat(document.documentElement.lang || undefined)
	const started = performance.now()

	const step = now => {
		const progress = Math.min(1, (now - started) / COUNT_FOR)
		const eased = 1 - Math.pow(1 - progress, 3)

		number.textContent = progress < 1 ? format.format(Math.round(target * eased)) : shown

		if (progress < 1) {
			requestAnimationFrame(step)
		}
	}

	requestAnimationFrame(step)
}

const arrive = () => {
	const hidden = !overview.offsetParent

	if (still || hidden) {
		overview.classList.remove(ENTERING)

		return
	}

	overview.querySelectorAll('[data-count]').forEach(countUp)
	setTimeout(() => overview.classList.remove(ENTERING), ARRIVED_AFTER)
}

/** The New menu: opens on its button, walks with the arrow keys, closes on Escape, Tab or a click elsewhere */

const makeMenu = holder => {
	const button = holder.querySelector('button')
	const menu = holder.querySelector('[role="menu"]')
	const items = [...menu.querySelectorAll('[role="menuitem"]')]

	const isOpen = () => !menu.hidden

	const open = () => {
		menu.hidden = false
		button.setAttribute('aria-expanded', 'true')
	}

	const close = () => {
		menu.hidden = true
		button.setAttribute('aria-expanded', 'false')
	}

	const focusItem = index => items.at(index % items.length).focus()

	const openFrom = event => {
		if (!(event.key in MENU_STEPS)) {
			return
		}

		event.preventDefault()
		open()
		focusItem(event.key === 'ArrowDown' ? 0 : -1)
	}

	const walk = event => {
		const focused = items.indexOf(document.activeElement)
		const moves = { ...MENU_STEPS, Home: -focused, End: items.length - 1 - focused }

		if (event.key === 'Tab') {
			close()
		}

		if (!(event.key in moves)) {
			return
		}

		event.preventDefault()
		focusItem(focused + moves[event.key])
	}

	const closeOnEscape = event => {
		if (event.key !== 'Escape' || !isOpen()) {
			return
		}

		close()
		button.focus()
	}

	const closeFromOutside = event => {
		if (!holder.contains(event.target)) {
			close()
		}
	}

	button.addEventListener('click', () => (isOpen() ? close() : open()))
	button.addEventListener('keydown', openFrom)
	menu.addEventListener('keydown', walk)
	holder.addEventListener('keydown', closeOnEscape)
	document.addEventListener('pointerdown', closeFromOutside)
}

/** Reading a chart: a day's count follows the pointer, or the arrow keys once the chart has focus */

const addPart = (plot, name) => {
	const part = document.createElement('span')

	part.className = name
	part.hidden = true

	return plot.appendChild(part)
}

const describe = (tip, mark, chart) => {
	const count = document.createElement('strong')
	const noun = mark.value === 1 ? chart.dataset.one : chart.dataset.many

	count.textContent = `${mark.value.toLocaleString()} ${noun}`
	tip.replaceChildren(count, mark.label)
}

const within = (index, marks) => Math.min(marks.length - 1, Math.max(0, index))

const makeReadable = chart => {
	const marks = JSON.parse(chart.dataset.marks)
	const plot = chart.querySelector('.tomorrow-chart__plot')
	const bars = [...plot.querySelectorAll('.tomorrow-chart__bar')]
	const guide = addPart(plot, 'tomorrow-chart__guide')
	const point = addPart(plot, 'tomorrow-chart__point tomorrow-chart__point--hover')
	const tip = addPart(plot, 'tomorrow-chart__tip')
	const parts = bars.length ? [tip] : [guide, point, tip]
	let current = marks.length - 1

	tip.setAttribute('role', 'status')

	const show = index => {
		const mark = marks[index]

		bars[current]?.classList.remove(CURRENT)
		bars[index]?.classList.add(CURRENT)

		current = index
		describe(tip, mark, chart)
		parts.forEach(part => (part.hidden = false))

		guide.style.left = `${mark.x}%`
		point.style.left = `${mark.x}%`
		point.style.top = `${mark.y}%`
		tip.style.left = `${mark.x}%`
		tip.classList.toggle('is-before', mark.x > HALFWAY)
	}

	const hide = () => {
		bars[current]?.classList.remove(CURRENT)
		parts.forEach(part => (part.hidden = true))
	}

	const nearest = event => {
		const box = plot.getBoundingClientRect()
		const across = (event.clientX - box.left) / box.width
		const index = bars.length ? Math.floor(across * marks.length) : Math.round(across * (marks.length - 1))

		return within(index, marks)
	}

	const walk = event => {
		if (!(event.key in STEPS)) {
			return
		}

		event.preventDefault()
		show(within(current + STEPS[event.key], marks))
	}

	plot.addEventListener('pointermove', event => show(nearest(event)))
	plot.addEventListener('pointerleave', hide)
	plot.addEventListener('focus', () => show(current))
	plot.addEventListener('blur', hide)
	plot.addEventListener('keydown', walk)
}

if (overview) {
	moveAboveColumns()
	matchAdminMenu()
	arrive()
	overview.querySelectorAll('.tomorrow-new').forEach(makeMenu)
	overview.querySelectorAll('.tomorrow-chart').forEach(makeReadable)
}
