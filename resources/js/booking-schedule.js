const weekdayKeys = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
const rupees = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR' });
const daysInMonth = (year, month) => new Date(Date.UTC(year, month + 1, 0)).getUTCDate();

export default function bookingSchedule() {
    return {
        bookingType: 'single',
        startDate: '',
        repeatCount: 1,
        repeatCountTouched: false,
        weekdays: [],
        monthDays: [],
        amount: '',
        limit: 0,

        configure(values) {
            Object.assign(this, values);
        },

        setBookingType(bookingType) {
            this.bookingType = bookingType;
            if (!this.repeatCountTouched) {
                this.repeatCount = bookingType === 'yearly' ? 5 : 1;
            }
        },

        selectDate(date) {
            this.bookingType = 'single';
            this.startDate = date;
            this.repeatCount = 1;
            this.repeatCountTouched = false;
            this.weekdays = [];
            this.monthDays = [];
        },

        get repeatCountLabel() {
            const labels = {
                weekly_pattern: 'Number of Weeks *',
                monthly: 'Number of Months *',
                yearly: 'Number of Years *',
                range: 'Number of Days *',
            };

            return labels[this.bookingType] ?? '';
        },

        get dateCount() {
            if (!this.startDate) return 0;
            if (this.bookingType === 'single') return 1;

            const start = new Date(this.startDate);
            const repeatCount = Number(this.repeatCount);
            if (!Number.isInteger(repeatCount) || repeatCount < 1) return 0;
            if (this.bookingType === 'range') return repeatCount;

            let count = 0;
            if (this.bookingType === 'weekly_pattern') {
                if (!this.weekdays.length) return 0;
                for (let offset = 0; offset < repeatCount * 7; offset += 1) {
                    const date = new Date(start);
                    date.setUTCDate(start.getUTCDate() + offset);
                    if (this.weekdays.includes(weekdayKeys[date.getUTCDay()])) count += 1;
                }

                return count;
            }

            if (this.bookingType === 'monthly') {
                if (!this.monthDays.length) return 0;
                for (let offset = 0; offset < repeatCount; offset += 1) {
                    const monthIndex = start.getUTCFullYear() * 12 + start.getUTCMonth() + offset;
                    const year = Math.floor(monthIndex / 12);
                    const month = monthIndex % 12;
                    const lastDay = daysInMonth(year, month);

                    for (const day of this.monthDays) {
                        if (day <= lastDay && Date.UTC(year, month, day) >= start.getTime()) count += 1;
                    }
                }

                return count;
            }

            if (this.bookingType === 'yearly') {
                const month = start.getUTCMonth();
                const day = start.getUTCDate();
                for (let offset = 0; offset < repeatCount; offset += 1) {
                    const year = start.getUTCFullYear() + offset;
                    if (day <= daysInMonth(year, month) && Date.UTC(year, month, day) >= start.getTime()) count += 1;
                }

                return count;
            }

            return 0;
        },

        get preview() {
            if (!this.startDate) return 'Choose a start date.';
            if (this.bookingType === 'single') return '1 booking';
            if (!Number.isInteger(Number(this.repeatCount)) || Number(this.repeatCount) < 1) return 'Enter a repeat count of at least 1.';
            if (this.bookingType === 'weekly_pattern' && !this.weekdays.length) return 'Choose one or more weekdays.';
            if (this.bookingType === 'monthly' && !this.monthDays.length) return 'Choose one or more calendar days.';
            const count = this.dateCount;
            if (!count) return 'No selected calendar days occur in this period.';
            if (count > this.limit) return 'Choose up to ' + this.limit + ' dates at a time.';
            const dates = count === 1 ? '1 booking' : count + ' bookings';
            if (!/^\d{1,16}(?:\.\d{1,2})?$/.test(this.amount)) return dates;
            const total = Math.round(Number(this.amount) * 100) * count / 100;
            return dates + ' · ' + rupees.format(total) + ' total';
        },
    };
}
