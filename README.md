# NextGenWare Woo Mega Menu Plugin

![Woo Mega Menu](https://img.shields.io/badge/WooCommerce-Extension-blue) ![Version](https://img.shields.io/badge/version-1.0.0-green) ![License](https://img.shields.io/badge/license-GPLv3-blue)

NextGenWare Woo Mega Menu Plugin is a **WooCommerce extension** that creates an **interactive mega menu** for displaying product categories and products. Enhance your users’ shopping experience with hover/click-based navigation and dynamic product loading.

---

## 🌟 Key Features

### Responsive Mega Menu System
- Separate desktop and mobile implementations  
- Toggle-based category navigation  
- **AJAX-powered product loading** for better performance  

### Multiple Display Styles
- **Card layout**: Grid-based product display  
- **List layout**: Columns with category images  
- Configurable via shortcode parameters  

### Interactive Elements
- Add to cart functionality directly from the menu  
- Real-time cart updates (quantity & total)  
- Product stock status indicators (in stock, out of stock, backorder)  
- Loading states and visual feedback  

### Mobile-Specific Features
- Collapsible category sections  
- Cart summary display within the menu  
- Quick access to **View Cart** and **Checkout** pages  
- Touch-optimized interface  

### Performance Optimizations
- Caching system (2-minute cache for product data)  
- Lazy loading of product information  
- Efficient AJAX implementation  

---

## ⚙️ Technical Implementation

### Main Components
- **Shortcode**: `[woo_mega_menu]` to embed the menu  
- AJAX handlers for product loading and cart operations  
- Responsive CSS with **mobile-first approach**  
- jQuery-based frontend interactions  

### Configuration Options
| Option | Description | Default |
|--------|-------------|---------|
| `count` | Number of products per category | 8 |
| `style` | Display style: `card` or `list` | `card` |
| `event` | Trigger method: `hover` or `click` | `hover` |

### WooCommerce Integration
- Seamless integration with WooCommerce cart system  
- Support for product variations and stock status  
- Compatible with WooCommerce's pricing and product data  

---

## 🛒 User Experience

The plugin provides a **smooth shopping navigation** experience by allowing users to:

- Browse categories through a toggle menu  
- View products in a visually appealing layout  
- Add products to cart directly from the menu  
- See real-time cart updates  
- Access cart and checkout quickly  

**Mobile Experience:**  
Simplified experience with expandable categories and a consolidated cart summary for efficient mobile shopping.  

This plugin is **perfect for WooCommerce stores with many product categories**, providing an organized and seamless way for customers to browse and shop without navigating multiple pages.

---

## 📦 Installation

1. Upload the plugin to your `/wp-content/plugins/` directory.  
2. Activate the plugin through the **Plugins** menu in WordPress.  
3. Use the `[woo_mega_menu]` shortcode to display the mega menu.  
4. Configure shortcode options as needed (`count`, `style`, `event`).  

---

## 📄 License

This project is licensed under the **GPLv3 License**.

---

## 💡 Screenshot

![Mega Menu Preview](https://via.placeholder.com/800x400?text=Mega+Menu+Preview)

