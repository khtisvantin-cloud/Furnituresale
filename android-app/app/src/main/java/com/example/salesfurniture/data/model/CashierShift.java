package com.example.salesfurniture.data.model;

import java.math.BigDecimal;

public class CashierShift {
    private String id;
    private String userId;
    private String userName;
    private BigDecimal openingCash;
    private BigDecimal expectedCash;
    private BigDecimal closingCash;
    private String discrepancyNote;
    private String status; // "OPEN", "CLOSED"
    private String openedAt;
    private String closedAt;
    private int totalSalesCount;
    private BigDecimal totalSalesAmount;

    public CashierShift() {
        this.openingCash = BigDecimal.ZERO;
        this.expectedCash = BigDecimal.ZERO;
        this.closingCash = BigDecimal.ZERO;
        this.totalSalesAmount = BigDecimal.ZERO;
        this.status = "CLOSED";
    }

    public CashierShift(String id, String userId, String userName, BigDecimal openingCash, String openedAt) {
        this.id = id;
        this.userId = userId;
        this.userName = userName;
        this.openingCash = openingCash != null ? openingCash : BigDecimal.ZERO;
        this.expectedCash = this.openingCash;
        this.closingCash = BigDecimal.ZERO;
        this.discrepancyNote = "";
        this.status = "OPEN";
        this.openedAt = openedAt;
        this.closedAt = "";
        this.totalSalesCount = 0;
        this.totalSalesAmount = BigDecimal.ZERO;
    }

    public String getId() { return id; }
    public void setId(String id) { this.id = id; }

    public String getUserId() { return userId; }
    public void setUserId(String userId) { this.userId = userId; }

    public String getUserName() { return userName; }
    public void setUserName(String userName) { this.userName = userName; }

    public BigDecimal getOpeningCash() { return openingCash; }
    public void setOpeningCash(BigDecimal openingCash) { this.openingCash = openingCash; }

    public BigDecimal getExpectedCash() { return expectedCash; }
    public void setExpectedCash(BigDecimal expectedCash) { this.expectedCash = expectedCash; }

    public BigDecimal getClosingCash() { return closingCash; }
    public void setClosingCash(BigDecimal closingCash) { this.closingCash = closingCash; }

    public String getDiscrepancyNote() { return discrepancyNote; }
    public void setDiscrepancyNote(String discrepancyNote) { this.discrepancyNote = discrepancyNote; }

    public String getStatus() { return status; }
    public void setStatus(String status) { this.status = status; }

    public String getOpenedAt() { return openedAt; }
    public void setOpenedAt(String openedAt) { this.openedAt = openedAt; }

    public String getClosedAt() { return closedAt; }
    public void setClosedAt(String closedAt) { this.closedAt = closedAt; }

    public int getTotalSalesCount() { return totalSalesCount; }
    public void setTotalSalesCount(int totalSalesCount) { this.totalSalesCount = totalSalesCount; }

    public BigDecimal getTotalSalesAmount() { return totalSalesAmount; }
    public void setTotalSalesAmount(BigDecimal totalSalesAmount) { this.totalSalesAmount = totalSalesAmount; }

    public boolean isOpen() {
        return "OPEN".equalsIgnoreCase(status);
    }
}
