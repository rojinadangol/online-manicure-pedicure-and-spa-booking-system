<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spa Admin Panel - Product Management</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
            background: linear-gradient(135deg, #fdf2f8 0%, #faf5ff 100%);
            min-height: 100vh;
            padding: 24px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .admin-panel {
            background: white;
            border-radius: 16px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            padding: 32px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
            flex-wrap: wrap;
            gap: 16px;
        }

        .header h1 {
            font-size: 2rem;
            font-weight: bold;
            color: #374151;
        }

        .btn-primary {
            background: linear-gradient(135deg, #ec4899 0%, #8b5cf6 100%);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 14px 0 rgba(0, 0, 0, 0.1);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #db2777 0%, #7c3aed 100%);
            transform: translateY(-1px);
        }

        .add-form {
            background: #f9fafb;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 32px;
            border: 2px dashed #d1d5db;
            display: none;
        }

        .add-form.show {
            display: block;
        }

        .add-form h3 {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 16px;
            color: #374151;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 16px;
            margin-bottom: 16px;
        }

        .form-input, .form-select, .form-textarea {
            padding: 12px 16px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.2s ease;
        }

        .form-input:focus, .form-select:focus, .form-textarea:focus {
            outline: none;
            border-color: #ec4899;
            box-shadow: 0 0 0 3px rgba(236, 72, 153, 0.1);
        }

        .form-textarea {
            grid-column: 1 / -1;
            resize: vertical;
            min-height: 80px;
        }

        .form-buttons {
            display: flex;
            gap: 12px;
        }

        .btn-success {
            background: #10b981;
            color: white;
            padding: 8px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.2s ease;
        }

        .btn-success:hover {
            background: #059669;
        }

        .btn-secondary {
            background: #6b7280;
            color: white;
            padding: 8px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.2s ease;
        }

        .btn-secondary:hover {
            background: #4b5563;
        }

        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 32px;
        }

        .service-section h2 {
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
        }

        .medicure-title {
            color: #db2777;
        }

        .pedicure-title {
            color: #8b5cf6;
        }

        .service-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .service-card {
            border-radius: 12px;
            padding: 24px;
            border: 1px solid;
            transition: all 0.3s ease;
            cursor: default;
        }

        .medicure-card {
            background: #fdf2f8;
            border-color: #fbcfe8;
        }

        .pedicure-card {
            background: #faf5ff;
            border-color: #e9d5ff;
        }

        .service-card:hover {
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }

        .service-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }

        .service-name {
            font-size: 1.125rem;
            font-weight: 600;
            color: #374151;
        }

        .service-actions {
            display: flex;
            gap: 8px;
        }

        .btn-edit {
            background: #3b82f6;
            color: white;
            padding: 8px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s ease;
        }

        .btn-edit:hover {
            background: #2563eb;
        }

        .btn-delete {
            background: #ef4444;
            color: white;
            padding: 8px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s ease;
        }

        .btn-delete:hover {
            background: #dc2626;
        }

        .service-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }

        .service-price {
            font-weight: 500;
            font-size: 1.1rem;
        }

        .medicure-price {
            color: #db2777;
        }

        .pedicure-price {
            color: #8b5cf6;
        }

        .service-duration {
            color: #6b7280;
        }

        .service-description {
            color: #4b5563;
            font-size: 0.875rem;
            line-height: 1.4;
        }

        .edit-form {
            display: none;
        }

        .edit-form.show {
            display: block;
        }

        .edit-form .form-grid {
            margin-bottom: 16px;
        }

        .edit-form .form-input {
            width: 100%;
        }

        .edit-buttons {
            display: flex;
            gap: 8px;
        }

        .btn-save {
            background: #10b981;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: background 0.2s ease;
        }

        .btn-save:hover {
            background: #059669;
        }

        .btn-cancel {
            background: #6b7280;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: background 0.2s ease;
        }

        .btn-cancel:hover {
            background: #4b5563;
        }

        @media (max-width: 768px) {
            .services-grid {
                grid-template-columns: 1fr;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .header {
                flex-direction: column;
                align-items: stretch;
            }
            
            .header h1 {
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="admin-panel">
            <div class="header">
                <h1>Spa Admin Panel</h1>
                <button class="btn-primary" onclick="showAddForm()">
                    ➕ Add New Product
                </button>
            </div>

            <div id="addForm" class="add-form">
                <h3>Add New Product</h3>
                <div class="form-grid">
                    <input type="text" id="newName" class="form-input" placeholder="Product Name">
                    <select id="newCategory" class="form-select">
                        <option value="Medicure">Medicure</option>
                        <option value="Pedicure">Pedicure</option>
                    </select>
                    <input type="number" id="newDuration" class="form-input" placeholder="Duration (minutes)">
                    <input type="number" id="newPrice" class="form-input" placeholder="Price ($)" step="0.01">
                    <textarea id="newDescription" class="form-textarea" placeholder="Description" rows="3"></textarea>
                </div>
                <div class="form-buttons">
                    <button class="btn-success" onclick="addProduct()">Add Product</button>
                    <button class="btn-secondary" onclick="hideAddForm()">Cancel</button>
                </div>
            </div>

            <div class="services-grid">
                <div class="service-section">
                    <h2 class="medicure-title">💅 Medicure Services (<span id="medicureCount">0</span>)</h2>
                    <div id="medicureList" class="service-list"></div>
                </div>

                <div class="service-section">
                    <h2 class="pedicure-title">🦶 Pedicure Services (<span id="pedicureCount">0</span>)</h2>
                    <div id="pedicureList" class="service-list"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let products = [
            {
                id: 1,
                name: 'Classic Manicure',
                category: 'Medicure',
                duration: 45,
                price: 35,
                description: 'Complete nail care with cuticle treatment, shaping, and polish'
            },
            {
                id: 2,
                name: 'Gel Manicure',
                category: 'Medicure',
                duration: 60,
                price: 45,
                description: 'Long-lasting gel polish manicure with base and top coat'
            },
            {
                id: 3,
                name: 'French Manicure',
                category: 'Medicure',
                duration: 50,
                price: 40,
                description: 'Classic French tip manicure with white tips and clear base'
            },
            {
                id: 4,
                name: 'Relaxing Pedicure',
                category: 'Pedicure',
                duration: 60,
                price: 50,
                description: 'Foot soak, exfoliation, massage, and nail treatment'
            },
            {
                id: 5,
                name: 'Spa Pedicure',
                category: 'Pedicure',
                duration: 75,
                price: 65,
                description: 'Luxury pedicure with extended massage and moisturizing treatment'
            },
            {
                id: 6,
                name: 'Medical Pedicure',
                category: 'Pedicure',
                duration: 90,
                price: 80,
                description: 'Therapeutic pedicure for foot health and nail care'
            }
        ];

        let editingId = null;

        function showAddForm() {
            document.getElementById('addForm').classList.add('show');
        }

        function hideAddForm() {
            document.getElementById('addForm').classList.remove('show');
            clearAddForm();
        }

        function clearAddForm() {
            document.getElementById('newName').value = '';
            document.getElementById('newCategory').value = 'Medicure';
            document.getElementById('newDuration').value = '';
            document.getElementById('newPrice').value = '';
            document.getElementById('newDescription').value = '';
        }

        function addProduct() {
            const name = document.getElementById('newName').value;
            const category = document.getElementById('newCategory').value;
            const duration = parseInt(document.getElementById('newDuration').value);
            const price = parseFloat(document.getElementById('newPrice').value);
            const description = document.getElementById('newDescription').value;

            if (name && duration && price) {
                const newId = Math.max(...products.map(p => p.id)) + 1;
                products.push({
                    id: newId,
                    name,
                    category,
                    duration,
                    price,
                    description
                });
                hideAddForm();
                renderProducts();
            } else {
                alert('Please fill in all required fields');
            }
        }

        function deleteProduct(id) {
            if (confirm('Are you sure you want to delete this product?')) {
                products = products.filter(p => p.id !== id);
                renderProducts();
            }
        }

        function editProduct(id) {
            editingId = id;
            renderProducts();
        }

        function saveProduct(id) {
            const name = document.getElementById(`edit-name-${id}`).value;
            const duration = parseInt(document.getElementById(`edit-duration-${id}`).value);
            const price = parseFloat(document.getElementById(`edit-price-${id}`).value);
            const description = document.getElementById(`edit-description-${id}`).value;

            const productIndex = products.findIndex(p => p.id === id);
            if (productIndex !== -1) {
                products[productIndex] = {
                    ...products[productIndex],
                    name,
                    duration,
                    price,
                    description
                };
            }

            editingId = null;
            renderProducts();
        }

        function cancelEdit() {
            editingId = null;
            renderProducts();
        }

        function createProductCard(product) {
            const isEditing = editingId === product.id;
            const cardClass = product.category === 'Medicure' ? 'medicure-card' : 'pedicure-card';
            const priceClass = product.category === 'Medicure' ? 'medicure-price' : 'pedicure-price';

            if (isEditing) {
                return '<div class="service-card ' + cardClass + '">' +
                    '<div class="edit-form show">' +
                    '<div class="form-grid">' +
                    '<input type="text" id="edit-name-' + product.id + '" class="form-input" value="' + product.name + '">' +
                    '<input type="number" id="edit-duration-' + product.id + '" class="form-input" value="' + product.duration + '">' +
                    '<input type="number" id="edit-price-' + product.id + '" class="form-input" value="' + product.price + '" step="0.01">' +
                    '<textarea id="edit-description-' + product.id + '" class="form-textarea" rows="3">' + product.description + '</textarea>' +
                    '</div>' +
                    '<div class="edit-buttons">' +
                    '<button class="btn-save" onclick="saveProduct(' + product.id + ')">💾 Save</button>' +
                    '<button class="btn-cancel" onclick="cancelEdit()">❌ Cancel</button>' +
                    '</div>' +
                    '</div>' +
                    '</div>';
            }

            return '<div class="service-card ' + cardClass + '">' +
                '<div class="service-header">' +
                '<h3 class="service-name">' + product.name + '</h3>' +
                '<div class="service-actions">' +
                '<button class="btn-edit" onclick="editProduct(' + product.id + ')">✏️</button>' +
                '<button class="btn-delete" onclick="deleteProduct(' + product.id + ')">🗑️</button>' +
                '</div>' +
                '</div>' +
                '<div class="service-info">' +
                '<span class="service-price ' + priceClass + '">

        function renderProducts() {
            const medicureProducts = products.filter(p => p.category === 'Medicure');
            const pedicureProducts = products.filter(p => p.category === 'Pedicure');

            document.getElementById('medicureCount').textContent = medicureProducts.length;
            document.getElementById('pedicureCount').textContent = pedicureProducts.length;

            document.getElementById('medicureList').innerHTML = medicureProducts
                .map(product => createProductCard(product))
                .join('');

            document.getElementById('pedicureList').innerHTML = pedicureProducts
                .map(product => createProductCard(product))
                .join('');
        }

        // Initial render
        renderProducts();
    </script>
</body>
</html> + product.price + '</span>' +
                '<span class="service-duration">' + product.duration + ' min</span>' +
                '</div>' +
                '<p class="service-description">' + product.description + '</p>' +
                '</div>';
        }

        function renderProducts() {
            const medicureProducts = products.filter(p => p.category === 'Medicure');
            const pedicureProducts = products.filter(p => p.category === 'Pedicure');

            document.getElementById('medicureCount').textContent = medicureProducts.length;
            document.getElementById('pedicureCount').textContent = pedicureProducts.length;

            document.getElementById('medicureList').innerHTML = medicureProducts
                .map(product => createProductCard(product))
                .join('');

            document.getElementById('pedicureList').innerHTML = pedicureProducts
                .map(product => createProductCard(product))
                .join('');
        }

        // Initial render
        renderProducts();
    </script>
</body>
</html>