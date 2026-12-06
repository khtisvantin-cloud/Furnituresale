package com.example.salesfurniture.data.remote;

import com.example.salesfurniture.data.model.User;
import com.google.gson.annotations.SerializedName;

import java.math.BigDecimal;
import java.util.List;

/**
 * Retrofit DTOs matching the JSON structures returned by the Laravel furniture-system API.
 */
public final class LaravelApiModels {

    private LaravelApiModels() {}

    public static class ApiResponse<T> {
        public boolean success;
        public String message;
        public T data;
    }

    public static class PaginatedData<T> {
        @SerializedName("current_page")
        public int currentPage;
        public List<T> data;
        public int total;
    }

    public static class LaravelUser {
        public long id;
        public String name;
        public String email;
        public String role;
        public String avatar;
        @SerializedName("avatar_url")
        public String avatarUrl;
    }

    public static class LaravelCategory {
        public long id;
        public String name;
        public String description;
        public String image;
    }

    public static class LaravelProduct {
        public long id;
        @SerializedName("category_id")
        public Long categoryId;
        public LaravelCategory category;
        public String name;
        public String sku;
        public String barcode;
        public BigDecimal price;
        public int stock;
        @SerializedName("reorder_level")
        public Integer reorderLevel;
        public String description;
        public String image;
    }

    public static class LaravelCustomer {
        public long id;
        public String name;
        public String phone;
        public String email;
        public String address;
        public String notes;
        @SerializedName("created_at")
        public String createdAt;
    }

    public static class LaravelCashierShift {
        public long id;
        @SerializedName("user_id")
        public long userId;
        public User cashier;
        @SerializedName("opening_cash")
        public BigDecimal openingCash;
        @SerializedName("cash_received")
        public BigDecimal cashReceived;
        @SerializedName("current_cash_received")
        public BigDecimal currentCashReceived;
        @SerializedName("expected_cash")
        public BigDecimal expectedCash;
        @SerializedName("current_expected_cash")
        public BigDecimal currentExpectedCash;
        @SerializedName("counted_cash")
        public BigDecimal countedCash;
        public BigDecimal difference;
        @SerializedName("discrepancy_note")
        public String discrepancyNote;
        @SerializedName("opened_at")
        public String openedAt;
        @SerializedName("closed_at")
        public String closedAt;
    }

    public static class LaravelOrderItem {
        public long id;
        @SerializedName("order_id")
        public long orderId;
        @SerializedName("product_id")
        public long productId;
        public int quantity;
        public BigDecimal price;
        public LaravelProduct product;
    }

    public static class LaravelOrderPayment {
        public long id;
        @SerializedName("order_id")
        public long orderId;
        @SerializedName("received_by")
        public Long receivedBy;
        public BigDecimal amount;
        @SerializedName("payment_method")
        public String paymentMethod;
        public String reference;
        @SerializedName("paid_at")
        public String paidAt;
    }

    public static class LaravelOrderReturnItem {
        public long id;
        @SerializedName("order_return_id")
        public long orderReturnId;
        @SerializedName("order_item_id")
        public long orderItemId;
        @SerializedName("product_id")
        public Long productId;
        @SerializedName("product_name")
        public String productName;
        public int quantity;
        @SerializedName("unit_price")
        public BigDecimal unitPrice;
    }

    public static class LaravelOrderReturn {
        public long id;
        @SerializedName("order_id")
        public long orderId;
        @SerializedName("processed_by")
        public Long processedBy;
        @SerializedName("returned_amount")
        public BigDecimal returnedAmount;
        @SerializedName("refund_amount")
        public BigDecimal refundAmount;
        @SerializedName("refund_method")
        public String refundMethod;
        public String reason;
        @SerializedName("returned_at")
        public String returnedAt;
        public List<LaravelOrderReturnItem> items;
    }

    public static class LaravelOrder {
        public long id;
        @SerializedName("user_id")
        public Long userId;
        @SerializedName("cashier_shift_id")
        public Long cashierShiftId;
        @SerializedName("customer_id")
        public Long customerId;
        @SerializedName("customer_name")
        public String customerName;
        public LaravelCustomer customer;
        @SerializedName("total_amount")
        public BigDecimal totalAmount;
        @SerializedName("amount_paid")
        public BigDecimal amountPaid;
        @SerializedName("balance_due")
        public BigDecimal balanceDue;
        @SerializedName("shipping_address")
        public String shippingAddress;
        @SerializedName("payment_method")
        public String paymentMethod;
        public String status;
        @SerializedName("created_at")
        public String createdAt;
        public List<LaravelOrderItem> items;
        public List<LaravelOrderPayment> payments;
        public List<LaravelOrderReturn> returns;
    }

    public static class LaravelSupplier {
        public long id;
        public String name;
        @SerializedName("contact_name")
        public String contactName;
        public String phone;
        public String email;
        public String address;
        public String notes;
    }

    public static class LaravelPurchaseItem {
        public long id;
        @SerializedName("product_id")
        public long productId;
        public int quantity;
        @SerializedName("unit_cost")
        public BigDecimal unitCost;
        public LaravelProduct product;
    }

    public static class LaravelPurchase {
        public long id;
        @SerializedName("supplier_id")
        public long supplierId;
        public LaravelSupplier supplier;
        @SerializedName("total_amount")
        public BigDecimal totalAmount;
        public String reference;
        public String notes;
        public String status;
        @SerializedName("received_at")
        public String receivedAt;
        public List<LaravelPurchaseItem> items;
    }

    public static class LaravelStockMovement {
        public long id;
        @SerializedName("product_id")
        public Long productId;
        @SerializedName("product_name")
        public String productName;
        public LaravelProduct product;
        @SerializedName("movement_type")
        public String movementType;
        @SerializedName("quantity_delta")
        public int quantityDelta;
        public String reason;
        @SerializedName("reference_type")
        public String referenceType;
        @SerializedName("reference_id")
        public Long referenceId;
        @SerializedName("created_at")
        public String createdAt;
    }

    public static class DashboardCounts {
        public int products;
        @SerializedName("low_stock_products")
        public int lowStockProducts;
        public int categories;
        public int customers;
        public int suppliers;
        public int orders;
        @SerializedName("open_shifts")
        public int openShifts;
    }

    public static class DashboardFinancials {
        @SerializedName("total_sales")
        public BigDecimal totalSales;
        @SerializedName("total_collected")
        public BigDecimal totalCollected;
        @SerializedName("total_outstanding")
        public BigDecimal totalOutstanding;
        @SerializedName("total_purchases")
        public BigDecimal totalPurchases;
    }

    public static class LaravelDashboardSummary {
        public DashboardCounts counts;
        public DashboardFinancials financials;
        @SerializedName("recent_orders")
        public List<LaravelOrder> recentOrders;
    }
}
