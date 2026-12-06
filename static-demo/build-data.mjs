// Snapshot of the services and areas the Worker needs for estimates and ZIP checks.
export default async function (base, getJSON) {
	const areas = await getJSON('/wp-json/sheerline/v1/areas');
	const services = await getJSON('/wp-json/sheerline/v1/services');
	return {
		areas: areas.map((a) => ({ name: a.name, zips: a.zips, extended: a.extended, eta: a.eta })),
		services: services.map((s) => ({ id: s.id, title: s.title, from: s.from, rate: s.rate, unit: s.unit, qty: s.qty, min: s.min, max: s.max, story: s.story })),
	};
}
