package com.example.salesfurniture.data.model;

import java.math.BigDecimal;
import java.util.ArrayList;
import java.util.List;

public class OrderReturn {
    private String id;
    private String orderNumber;
    private String orderId;
    private String rationalPerson;
    private String rationalStatus;
    private String userId;
    private String reason;
    private BigDecimal refundAmount;
    private String returnedAt;
    private List<OrderReturnItem> items;

    public OrderReturn() {
        this.orderId = "";
        this.rationalPerson = "";
        this.rationalStatus = "";
        this.userId = "";
        this.refundAmount = BigDecimal.ZERO;
        this.items = new ArrayList<>();
    }

    public OrderReturn(String id, String orderNumber, String reason, BigDecimal refundAmount, String returnedAt, List<OrderReturnItem> items) {
        this.id = id;
        this.orderNumber = orderNumber;
        this.orderId = "";
        this.rationalPerson = "";
        this.rationalStatus = "";
        this.userId = "";
        this.reason = reason;
        this.refundAmount = refundAmount != null ? refundAmount : BigDecimal.ZERO;
        this.returnedAt = returnedAt;
        this.items = items != null ? items : new ArrayList<>();
    }

    public OrderReturn(String id, String orderNumber, String orderId, String rationalPerson, String rationalStatus, String userId, String reason, BigDecimal refundAmount, String returnedAt, List<OrderReturnItem> items) {
        this.id = id;
        this.orderNumber = orderNumber;
        this.orderId = orderId;
        this.rationalPerson = rationalPerson;
        this.rationalStatus = rationalStatus;
        this.userId = userId;
        this.reason = reason;
        this.refundAmount = refundAmount != null ? refundAmount : BigDecimal.ZERO;
        this.returnedAt = returnedAt;
        this.items = items != null ? items : new ArrayList<>();
    }

    public String getId() { return id; }
    public void setId(String id) { this.id = id; }

    public String getOrderNumber() { return orderNumber; }
    public void setOrderNumber(String orderNumber) { this.orderNumber = orderNumber; }

    public String getOrderId() { return orderId; }
    public void setOrderId(String orderId) { this.orderId = orderId; }

    public String getRationalPerson() { return rationalPerson; }
    public void setRationalPerson(String rationalPerson) { this.rationalPerson = rationalPerson; }

    public String getRationalStatus() { return rationalStatus; }
    public void setRationalStatus(String rationalStatus) { this.rationalStatus = rationalStatus; }

    public String getUserId() { return userId; }
    public void setUserId(String userId) { this.userId = userId; }

    public String getReason() { return reason; }
    public void setReason(String reason) { this.reason = reason; }

    public BigDecimal getRefundAmount() { return refundAmount; }
    public void setRefundAmount(BigDecimal refundAmount) { this.refundAmount = refundAmount; }

    public String getReturnedAt() { return returnedAt; }
    public void setReturnedAt(String returnedAt) { this.returnedAt = returnedAt; }

    public List<OrderReturnItem> getItems() { return items; }
    public void setItems(List<OrderReturnItem> items) { this.items = items; }
}
