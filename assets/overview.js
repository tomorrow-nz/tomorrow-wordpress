const ENTERING = 'is-entering'
const ARRIVED_AFTER = 2000
const COUNT_FOR = 700
const STEPS = { ArrowLeft: -1, ArrowRight: 1 }
const HALFWAY = 50

const row = document.querySelector('.tomorrow-overview-row')
const overview = row?.querySelector('.tomorrow-overview')
const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches

/** The box is printed above the page; beside the columns its styles span it across two of them */
const moveBesideColumns = () => {
	document.getElementById('dashboard-widgets')?.prepend(row)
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
	const sparse = chart.classList.contains('tomorrow-chart--sparse')
	const guide = addPart(plot, 'tomorrow-chart__guide')
	const point = addPart(plot, 'tomorrow-chart__point tomorrow-chart__point--hover')
	const tip = addPart(plot, 'tomorrow-chart__tip')
	const parts = sparse ? [guide, tip] : [guide, point, tip]
	let current = marks.length - 1

	tip.setAttribute('role', 'status')

	const show = index => {
		const mark = marks[index]

		current = index
		describe(tip, mark, chart)
		parts.forEach(part => (part.hidden = false))

		guide.style.left = `${mark.x}%`
		point.style.left = `${mark.x}%`
		point.style.top = `${mark.y}%`
		tip.style.left = `${mark.x}%`
		tip.classList.toggle('is-before', mark.x > HALFWAY)
	}

	const hide = () => parts.forEach(part => (part.hidden = true))

	const nearest = event => {
		const box = plot.getBoundingClientRect()

		return within(Math.round(((event.clientX - box.left) / box.width) * (marks.length - 1)), marks)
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
	moveBesideColumns()
	arrive()
	overview.querySelectorAll('.tomorrow-chart').forEach(makeReadable)
}
