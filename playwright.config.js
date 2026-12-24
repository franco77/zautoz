module.exports = {
	testDir: './tests',
	fullyParallel: true,
	workers: 4,
	reporter: 'line',
	use: { baseURL: process.env.ZAUTOZ_URL || 'http://zzexpress.test', channel: 'chrome' },
};
