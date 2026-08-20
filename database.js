const sqlite3 = require('sqlite3').verbose();
const path = require('path');

const dbPath = path.resolve(__dirname, 'parkease.db');

const db = new sqlite3.Database(dbPath, (err) => {
    if (err) {
        console.error('❌ Error opening database:', err.message);
    } else {
        console.log('✅ Connected to the SQLite database (parkease.db).');
        initializeTables();
    }
});

function initializeTables() {
    // Create bookings table if it doesn't exist
    const createTableQuery = `CREATE TABLE IF NOT EXISTS bookings (
        bookingId TEXT PRIMARY KEY,
        slotId TEXT NOT NULL,
        name TEXT NOT NULL,
        phone TEXT NOT NULL,
        vehicleNumber TEXT NOT NULL,
        vehicleType TEXT NOT NULL,
        arrivalDate TEXT NOT NULL,
        arrivalTime TEXT NOT NULL,
        duration INTEGER NOT NULL,
        paymentMethod TEXT NOT NULL,
        cost INTEGER NOT NULL,
        timestamp TEXT NOT NULL
    )`;

    db.run(createTableQuery, (err) => {
        if (err) {
            console.error('❌ Error creating bookings table:', err.message);
        } else {
            console.log('📋 Bookings table ready.');
            seedInitialDataIfEmpty();
        }
    });
}

function seedInitialDataIfEmpty() {
    db.get(`SELECT COUNT(*) AS count FROM bookings`, [], (err, row) => {
        if (err) {
            console.error('❌ Error checking initial table count:', err.message);
            return;
        }

        if (row && row.count === 0) {
            console.log('🌱 Database is empty. Seeding initial realistic sample bookings...');

            const today = new Date().toISOString().split('T')[0];
            const timestamp = new Date().toLocaleString();

            const seedBookings = [
                ['PE-10482', 'A2', 'Rahul Sharma', '9876543210', 'DL-3C-AS-9876', 'Car', today, '10:00', 3, 'UPI', 150, timestamp],
                ['PE-39281', 'B4', 'Vikram Singh', '9988776655', 'HR-26-Z-1122', 'Bike', today, '14:30', 2, 'Card', 40, timestamp],
                ['PE-88421', 'C4', 'Priyanka Sen', '9560123456', 'UP-16-EV-5544', 'EV', today, '11:15', 4, 'Wallet', 480, timestamp]
            ];

            const insertSql = `INSERT INTO bookings 
                (bookingId, slotId, name, phone, vehicleNumber, vehicleType, arrivalDate, arrivalTime, duration, paymentMethod, cost, timestamp)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)`;

            const stmt = db.prepare(insertSql);
            seedBookings.forEach(b => {
                stmt.run(b, (err) => {
                    if (err) console.error(`❌ Error seeding slot ${b[1]}:`, err.message);
                });
            });
            stmt.finalize(() => {
                console.log('✨ Database successfully seeded with 3 sample bookings (A2, B4, C4).');
            });
        }
    });
}

module.exports = db;
