const express = require('express');
const cors = require('cors');
const path = require('path');
const db = require('./database');

const app = express();
const PORT = process.env.PORT || 3000;

// Middleware
app.use(cors());
app.use(express.json());
app.use(express.urlencoded({ extended: true }));
app.use(express.static(path.join(__dirname, 'public')));

// Admin Credentials
const ADMIN_PASSWORD = process.env.ADMIN_PASSWORD || 'admin';
const ADMIN_TOKEN = process.env.ADMIN_TOKEN || 'secure-admin-token-12345';

// Slots Configuration Reference
const SLOTS_CONFIG = {
    // Row A: Standard Cars
    'A1': { id: 'A1', type: 'Car', rate: 50, icon: '🚗' },
    'A2': { id: 'A2', type: 'Car', rate: 50, icon: '🚗' },
    'A3': { id: 'A3', type: 'Car', rate: 50, icon: '🚗' },
    'A4': { id: 'A4', type: 'Car', rate: 50, icon: '🚗' },
    'A5': { id: 'A5', type: 'Car', rate: 50, icon: '🚗' },
    // Row B: Two Wheelers / Bikes
    'B1': { id: 'B1', type: 'Bike', rate: 20, icon: '🏍️' },
    'B2': { id: 'B2', type: 'Bike', rate: 20, icon: '🏍️' },
    'B3': { id: 'B3', type: 'Bike', rate: 20, icon: '🏍️' },
    'B4': { id: 'B4', type: 'Bike', rate: 20, icon: '🏍️' },
    'B5': { id: 'B5', type: 'Bike', rate: 20, icon: '🏍️' },
    // Row C: Heavy Vehicles & Electric Vehicles
    'C1': { id: 'C1', type: 'SUV', rate: 80, icon: '🚙' },
    'C2': { id: 'C2', type: 'SUV', rate: 80, icon: '🚙' },
    'C3': { id: 'C3', type: 'SUV', rate: 80, icon: '🚙' },
    'C4': { id: 'C4', type: 'EV', rate: 120, icon: '⚡' },
    'C5': { id: 'C5', type: 'EV', rate: 120, icon: '⚡' }
};

// Admin Authentication Middleware
function requireAdmin(req, res, next) {
    const authHeader = req.headers.authorization;
    if (authHeader === `Bearer ${ADMIN_TOKEN}`) {
        next();
    } else {
        res.status(401).json({ error: 'Unauthorized access. Valid admin token required.' });
    }
}

// ==========================================
// API ENDPOINTS
// ==========================================

// Health Check
app.get('/api/health', (req, res) => {
    res.json({
        status: 'healthy',
        service: 'ParkEase Parking API Server',
        uptime: `${Math.floor(process.uptime())}s`,
        timestamp: new Date().toISOString()
    });
});

// Slot Configuration API
app.get('/api/slots', (req, res) => {
    res.json({
        totalSlots: Object.keys(SLOTS_CONFIG).length,
        slots: SLOTS_CONFIG
    });
});

// Admin Login
app.post('/api/login', (req, res) => {
    const { password } = req.body;
    if (!password) {
        return res.status(400).json({ error: 'Password is required' });
    }
    if (password === ADMIN_PASSWORD) {
        res.json({ message: 'Login successful', token: ADMIN_TOKEN });
    } else {
        res.status(401).json({ error: 'Invalid admin password' });
    }
});

// Verify Admin Token
app.get('/api/admin/verify', requireAdmin, (req, res) => {
    res.json({ valid: true, message: 'Admin token is valid' });
});

// Get all bookings (Protected Admin Endpoint)
app.get('/api/admin/bookings', requireAdmin, (req, res) => {
    db.all(`SELECT * FROM bookings ORDER BY timestamp DESC`, [], (err, rows) => {
        if (err) {
            console.error('Error fetching admin bookings:', err.message);
            return res.status(500).json({ error: 'Failed to fetch bookings' });
        }
        res.json(rows);
    });
});

// Protected Admin Delete Booking
app.delete('/api/admin/bookings/:slotId', requireAdmin, (req, res) => {
    const slotId = req.params.slotId.toUpperCase();

    db.run(`DELETE FROM bookings WHERE UPPER(slotId) = ?`, [slotId], function(err) {
        if (err) {
            console.error('Error deleting booking (admin):', err.message);
            return res.status(500).json({ error: 'Failed to cancel booking' });
        }
        if (this.changes === 0) {
            return res.status(404).json({ error: `No active booking found for slot ${slotId}` });
        }
        res.json({ message: `Booking for slot ${slotId} cancelled successfully by admin` });
    });
});

// Get active bookings (Public Endpoint)
app.get('/api/bookings', (req, res) => {
    db.all(`SELECT * FROM bookings`, [], (err, rows) => {
        if (err) {
            console.error('Error fetching bookings:', err.message);
            return res.status(500).json({ error: 'Failed to fetch bookings' });
        }

        if (req.query.format === 'array') {
            return res.json(rows);
        }

        // Default: Return object keyed by slotId for frontend grid mapping
        const bookingsObj = {};
        rows.forEach(row => {
            bookingsObj[row.slotId] = row;
        });

        res.json(bookingsObj);
    });
});

// Search Bookings (Public Search API)
app.get('/api/bookings/search', (req, res) => {
    const query = (req.query.query || '').trim();

    if (!query) {
        return res.status(400).json({ error: 'Search query parameter "query" is required' });
    }

    const searchTerm = `%${query}%`;
    const sql = `SELECT * FROM bookings 
        WHERE UPPER(slotId) LIKE UPPER(?) 
           OR UPPER(bookingId) LIKE UPPER(?) 
           OR UPPER(name) LIKE UPPER(?) 
           OR UPPER(vehicleNumber) LIKE UPPER(?) 
           OR phone LIKE ?`;

    db.all(sql, [searchTerm, searchTerm, searchTerm, searchTerm, searchTerm], (err, rows) => {
        if (err) {
            console.error('Error searching bookings:', err.message);
            return res.status(500).json({ error: 'Failed to search bookings' });
        }
        res.json({ count: rows.length, results: rows });
    });
});

// Get Specific Booking Details by Slot ID
app.get('/api/bookings/:slotId', (req, res) => {
    const slotId = req.params.slotId.toUpperCase();

    db.get(`SELECT * FROM bookings WHERE UPPER(slotId) = ?`, [slotId], (err, row) => {
        if (err) {
            console.error('Error fetching booking detail:', err.message);
            return res.status(500).json({ error: 'Database error' });
        }
        if (!row) {
            return res.status(404).json({ error: `Slot ${slotId} is currently available` });
        }
        res.json(row);
    });
});

// Create a new booking (Public Endpoint)
app.post('/api/bookings', (req, res) => {
    let {
        bookingId, slotId, name, phone, vehicleNumber, 
        vehicleType, arrivalDate, arrivalTime, duration, 
        paymentMethod, cost, timestamp
    } = req.body;

    // Field Validation
    if (!slotId || !name || !phone || !vehicleNumber || !arrivalDate || !arrivalTime || !duration) {
        return res.status(400).json({ error: 'Missing required booking parameters.' });
    }

    slotId = slotId.toUpperCase();
    vehicleNumber = vehicleNumber.toUpperCase();

    if (!SLOTS_CONFIG[slotId]) {
        return res.status(400).json({ error: `Invalid slot ID ${slotId}` });
    }

    // Auto-generate bookingId if missing
    if (!bookingId) {
        bookingId = 'PE-' + Math.floor(10000 + Math.random() * 90000);
    }

    // Calculate cost if missing
    const numDuration = parseInt(duration);
    if (isNaN(numDuration) || numDuration <= 0) {
        return res.status(400).json({ error: 'Duration must be a positive number of hours.' });
    }

    if (!cost) {
        const rate = SLOTS_CONFIG[slotId].rate;
        cost = rate * numDuration;
    }

    if (!timestamp) {
        timestamp = new Date().toLocaleString();
    }

    // Check if slot is already reserved
    db.get(`SELECT * FROM bookings WHERE UPPER(slotId) = ?`, [slotId], (err, existingRow) => {
        if (err) {
            console.error('Error checking slot reservation:', err.message);
            return res.status(500).json({ error: 'Database verification failed' });
        }
        if (existingRow) {
            return res.status(400).json({ error: `Slot ${slotId} is already reserved by ${existingRow.name}` });
        }

        // Insert new booking
        const insertSql = `INSERT INTO bookings 
            (bookingId, slotId, name, phone, vehicleNumber, vehicleType, arrivalDate, arrivalTime, duration, paymentMethod, cost, timestamp)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)`;
        
        const params = [
            bookingId, slotId, name, phone, vehicleNumber, 
            vehicleType || SLOTS_CONFIG[slotId].type, 
            arrivalDate, arrivalTime, numDuration, 
            paymentMethod || 'UPI', cost, timestamp
        ];

        db.run(insertSql, params, function(err) {
            if (err) {
                console.error('Error inserting booking:', err.message);
                return res.status(500).json({ error: 'Failed to create booking in database' });
            }
            console.log(`✅ Booking created: ${bookingId} for Slot ${slotId} (${name})`);
            res.status(201).json({
                message: 'Booking created successfully',
                bookingId,
                slotId,
                cost
            });
        });
    });
});

// Cancel a booking (Public User Cancellation Endpoint)
app.delete('/api/bookings/:slotId', (req, res) => {
    const slotId = req.params.slotId.toUpperCase();

    db.run(`DELETE FROM bookings WHERE UPPER(slotId) = ?`, [slotId], function(err) {
        if (err) {
            console.error('Error deleting booking:', err.message);
            return res.status(500).json({ error: 'Failed to cancel booking' });
        }
        if (this.changes === 0) {
            return res.status(404).json({ error: `Booking not found for slot ${slotId}` });
        }
        console.log(`💥 Booking cancelled for slot ${slotId}`);
        res.json({ message: `Booking for slot ${slotId} cancelled successfully` });
    });
});

// System Analytics & Stats API Endpoint
app.get('/api/stats', (req, res) => {
    db.all(`SELECT * FROM bookings`, [], (err, rows) => {
        if (err) {
            console.error('Error calculating stats:', err.message);
            return res.status(500).json({ error: 'Failed to compute analytics' });
        }

        const totalSlots = Object.keys(SLOTS_CONFIG).length;
        const bookedSlots = rows.length;
        const availableSlots = totalSlots - bookedSlots;
        const occupancyRate = Math.round((bookedSlots / totalSlots) * 100);
        const totalRevenue = rows.reduce((sum, row) => sum + (row.cost || 0), 0);

        // Vehicle type breakdown
        const typeBreakdown = { Car: 0, Bike: 0, SUV: 0, EV: 0 };
        rows.forEach(r => {
            if (typeBreakdown[r.vehicleType] !== undefined) {
                typeBreakdown[r.vehicleType]++;
            }
        });

        res.json({
            totalSlots,
            bookedSlots,
            availableSlots,
            occupancyRate: `${occupancyRate}%`,
            totalRevenue: `₹${totalRevenue}`,
            vehicleBreakdown: typeBreakdown
        });
    });
});

// Contact Form Handler Endpoint
app.post('/api/contact', (req, res) => {
    const { name, email, message } = req.body;
    if (!name || !email || !message) {
        return res.status(400).json({ error: 'Please provide name, email, and message.' });
    }
    console.log(`📩 Contact Form Message from ${name} (${email}): ${message}`);
    res.json({ message: 'Thank you for reaching out! Your message has been received.' });
});

// 404 Route Handler
app.use((req, res) => {
    res.status(404).json({ error: 'Endpoint not found' });
});

// Global Error Handler
app.use((err, req, res, next) => {
    console.error('Unhandled Server Error:', err.stack);
    res.status(500).json({ error: 'Internal Server Error' });
});

// Start Server
app.listen(PORT, () => {
    console.log(`==================================================`);
    console.log(`🚀 ParkEase Backend Server is running!`);
    console.log(`🌐 URL: http://localhost:${PORT}`);
    console.log(`🔑 Admin Login: Password = "${ADMIN_PASSWORD}"`);
    console.log(`==================================================`);
});
