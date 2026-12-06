package com.example.salesfurniture.data.model;

import java.math.BigDecimal;

public class OrderPayment {
    private String id;
    private String orderNumber;
    private String userId;
    private BigDecimal amount;
    private String paymentMethod; // "CASH", "CARD", "BANK_TRANSFER", "INSTALLMENT"
    private String deposit;
    private String depositInstallment;
    private String reasoned;
    private String paidAt;
    private String reference;

    public OrderPayment() {
        this.userId = "";
        this.amount = BigDecimal.ZERO;
        this.deposit = "";
        this.depositInstallment = "";
        this.reasoned = "";
    }

    public OrderPayment(String id, String orderNumber, BigDecimal amount, String paymentMethod, String paidAt, String reference) {
        this.id = id;
        this.orderNumber = orderNumber;
        this.userId = "";
        this.amount = amount != null ? amount : BigDecimal.ZERO;
        this.paymentMethod = paymentMethod;
        this.deposit = "";
        this.depositInstallment = "";
        this.reasoned = "";
        this.paidAt = paidAt;
        this.reference = reference;
    }

    public OrderPayment(String id, String orderNumber, String userId, BigDecimal amount, String paymentMethod, String deposit, String depositInstallment, String reasoned, String paidAt, String reference) {
        this.id = id;
        this.orderNumber = orderNumber;
        this.userId = userId;
        this.amount = amount != null ? amount : BigDecimal.ZERO;
        this.paymentMethod = paymentMethod;
        this.deposit = deposit;
        this.depositInstallment = depositInstallment;
        this.reasoned = reasoned;
        this.paidAt = paidAt;
        this.reference = reference;
    }

    public String getId() { return id; }
    public void setId(String id) { this.id = id; }

    public String getOrderNumber() { return orderNumber; }
    public void setOrderNumber(String orderNumber) { this.orderNumber = orderNumber; }

    public String getUserId() { return userId; }
    public void setUserId(String userId) { this.userId = userId; }

    public BigDecimal getAmount() { return amount; }
    public void setAmount(BigDecimal amount) { this.amount = amount; }

    public String getPaymentMethod() { return paymentMethod; }
    public void setPaymentMethod(String paymentMethod) { this.paymentMethod = paymentMethod; }

    public String getDeposit() { return deposit; }
    public void setDeposit(String deposit) { this.deposit = deposit; }

    public String getDepositInstallment() { return depositInstallment; }
    public void setDepositInstallment(String depositInstallment) { this.depositInstallment = depositInstallment; }

    public String getReasoned() { return reasoned; }
    public void setReasoned(String reasoned) { this.reasoned = reasoned; }

    public String getPaidAt() { return paidAt; }
    public void setPaidAt(String paidAt) { this.paidAt = paidAt; }

    public String getReference() { return reference; }
    public void setReference(String reference) { this.reference = reference; }
}
