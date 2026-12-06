package com.example.salesfurniture.data.model;

import java.math.BigDecimal;
import java.util.ArrayList;
import java.util.List;

public class Order {
    private String orderNumber;
    private String customerId;
    private String customerName;
    private String userId;
    private String shiftId;
    private BigDecimal subtotal;
    private BigDecimal total;
    private BigDecimal paidAmount;
    private BigDecimal balanceDue;
    private String shippingAddress;
    private String deliveryDate;
    private String deliveryStatus; // "PENDING", "SHIPPED", "DELIVERED"
    private String status; // "PAID", "PARTIAL", "RETURNED", "CANCELLED"
    private String createdAt;
    private List<OrderItem> items;
    private List<OrderPayment> payments;
    private List<OrderReturn> returns;

    public Order() {
        this.userId = "";
        this.subtotal = BigDecimal.ZERO;
        this.total = BigDecimal.ZERO;
        this.paidAmount = BigDecimal.ZERO;
        this.balanceDue = BigDecimal.ZERO;
        this.shippingAddress = "";
        this.deliveryDate = "";
        this.deliveryStatus = "PENDING";
        this.status = "PARTIAL";
        this.items = new ArrayList<>();
        this.payments = new ArrayList<>();
        this.returns = new ArrayList<>();
    }

    public Order(String orderNumber, String customerId, String customerName, String shiftId, BigDecimal subtotal, BigDecimal total, BigDecimal paidAmount, String createdAt, List<OrderItem> items) {
        this.orderNumber = orderNumber;
        this.customerId = customerId;
        this.customerName = customerName;
        this.userId = "";
        this.shiftId = shiftId;
        this.subtotal = subtotal != null ? subtotal : BigDecimal.ZERO;
        this.total = total != null ? total : BigDecimal.ZERO;
        this.paidAmount = paidAmount != null ? paidAmount : BigDecimal.ZERO;
        this.balanceDue = this.total.subtract(this.paidAmount);
        if (this.balanceDue.compareTo(BigDecimal.ZERO) <= 0) {
            this.balanceDue = BigDecimal.ZERO;
            this.status = "PAID";
        } else {
            this.status = "PARTIAL";
        }
        this.shippingAddress = "";
        this.deliveryDate = "";
        this.deliveryStatus = "PENDING";
        this.createdAt = createdAt;
        this.items = items != null ? items : new ArrayList<>();
        this.payments = new ArrayList<>();
        this.returns = new ArrayList<>();
    }

    public String getOrderNumber() { return orderNumber; }
    public void setOrderNumber(String orderNumber) { this.orderNumber = orderNumber; }

    public String getCustomerId() { return customerId; }
    public void setCustomerId(String customerId) { this.customerId = customerId; }

    public String getCustomerName() { return customerName; }
    public void setCustomerName(String customerName) { this.customerName = customerName; }

    public String getUserId() { return userId; }
    public void setUserId(String userId) { this.userId = userId; }

    public String getShiftId() { return shiftId; }
    public void setShiftId(String shiftId) { this.shiftId = shiftId; }

    public BigDecimal getSubtotal() { return subtotal; }
    public void setSubtotal(BigDecimal subtotal) { this.subtotal = subtotal; }

    public BigDecimal getTotal() { return total; }
    public void setTotal(BigDecimal total) { this.total = total; }

    public BigDecimal getPaidAmount() { return paidAmount; }
    public void setPaidAmount(BigDecimal paidAmount) { this.paidAmount = paidAmount; }

    public BigDecimal getBalanceDue() { return balanceDue; }
    public void setBalanceDue(BigDecimal balanceDue) { this.balanceDue = balanceDue; }

    public String getShippingAddress() { return shippingAddress; }
    public void setShippingAddress(String shippingAddress) { this.shippingAddress = shippingAddress; }

    public String getDeliveryDate() { return deliveryDate; }
    public void setDeliveryDate(String deliveryDate) { this.deliveryDate = deliveryDate; }

    public String getDeliveryStatus() { return deliveryStatus; }
    public void setDeliveryStatus(String deliveryStatus) { this.deliveryStatus = deliveryStatus; }

    public String getStatus() { return status; }
    public void setStatus(String status) { this.status = status; }

    public String getCreatedAt() { return createdAt; }
    public void setCreatedAt(String createdAt) { this.createdAt = createdAt; }

    public List<OrderItem> getItems() { return items; }
    public void setItems(List<OrderItem> items) { this.items = items; }

    public List<OrderPayment> getPayments() { return payments; }
    public void setPayments(List<OrderPayment> payments) { this.payments = payments; }

    public List<OrderReturn> getReturns() { return returns; }
    public void setReturns(List<OrderReturn> returns) { this.returns = returns; }

    public void recalculateTotals() {
        BigDecimal sum = BigDecimal.ZERO;
        for (OrderItem item : items) {
            if (item.getSubtotal() != null) {
                sum = sum.add(item.getSubtotal());
            }
        }
        this.subtotal = sum;
        this.total = sum;

        BigDecimal paidSum = BigDecimal.ZERO;
        for (OrderPayment p : payments) {
            if (p.getAmount() != null) {
                paidSum = paidSum.add(p.getAmount());
            }
        }
        this.paidAmount = paidSum;

        BigDecimal due = this.total.subtract(this.paidAmount);
        if (due.compareTo(BigDecimal.ZERO) <= 0) {
            this.balanceDue = BigDecimal.ZERO;
            if (!"RETURNED".equalsIgnoreCase(this.status)) {
                this.status = "PAID";
            }
        } else {
            this.balanceDue = due;
            if (!"RETURNED".equalsIgnoreCase(this.status)) {
                this.status = "PARTIAL";
            }
        }
    }
}
