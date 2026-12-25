const weekdayKeys = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
const isoDate = date => date.toISOString().slice(0, 10);
const rupees = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR' });

export default function bookingSchedule() {
    return {
        bookingType: 'single',
        startDate: '',
        endDate: '',
        weekdays: [],
        amount: '',
        limit: 0,

        configure(values) {
            Object.assign(this, values);
        },

        selectDate(date) {
            this.bookingType = 'single';
            this.startDate = date;
            this.endDate = '';
            this.weekdays = [];
        },

        setPeriod(period) {
            if (!this.startDate) return;
            const start = new Date(this.startDate);
            const end = new Date(start);

            if (period === 'month' || period === 'year') {
                if (period === 'year') start.setUTCMonth(0);
                start.setUTCDate(1);
                this.startDate = isoDate(start);
                end.setUTCMonth(period === 'year' ? 12 : start.getUTCMonth() + 1, 0);
            } else if (period === 'week') {
                end.setUTCDate(start.getUTCDate() + 6);
            } else {
                // End on the day before the same date in the target month, capped at month end.
                end.setUTCMonth(start.getUTCMonth() + Number(period) + 1, 0);
                if (start.getUTCDate() <= end.getUTCDate()) {
                    end.setUTCDate(start.getUTCDate() - 1);
                }
            }
            this.endDate = isoDate(end);
        },

        get dateCount() {
            if (!this.startDate) return 0;
            if (this.bookingType === 'single') return 1;
            if (!this.endDate || this.endDate < this.startDate) return 0;

            const start = new Date(this.startDate);
            const days = (new Date(this.endDate) - start) / 86400000 + 1;
            if (this.bookingType === 'range') return days;

            return this.weekdays.reduce((count, weekday) => {
                const offset = (weekdayKeys.indexOf(weekday) - start.getUTCDay() + 7) % 7;
                return count + Math.ceil((days - offset) / 7);
            }, 0);
        },

        get preview() {
            if (!this.startDate || !this.endDate) return 'Choose the first and last dates.';
            if (this.endDate < this.startDate) return 'End date must be on or after the start date.';
            if (this.bookingType === 'weekly_pattern' && !this.weekdays.length) return 'Choose one or more weekdays.';
            const count = this.dateCount;
            if (!count) return 'No selected weekdays fall in this range.';
            if (count > this.limit) return 'Choose up to ' + this.limit + ' dates at a time.';
            const dates = count === 1 ? '1 booking' : count + ' bookings';
            if (!/^\d{1,16}(?:\.\d{1,2})?$/.test(this.amount)) return dates;
            const total = Math.round(Number(this.amount) * 100) * count / 100;
            return dates + ' · ' + rupees.format(total) + ' total';
        },
    };
}
