package com.example.salesfurniture.data.remote;

import com.example.salesfurniture.BuildConfig;
import com.example.salesfurniture.data.model.CashierShift;
import com.example.salesfurniture.data.model.Category;
import com.example.salesfurniture.data.model.Customer;
import com.example.salesfurniture.data.model.Order;
import com.example.salesfurniture.data.model.OrderItem;
import com.example.salesfurniture.data.model.OrderPayment;
import com.example.salesfurniture.data.model.OrderReturn;
import com.example.salesfurniture.data.model.OrderReturnItem;
import com.example.salesfurniture.data.model.Product;
import com.example.salesfurniture.data.model.Purchase;
import com.example.salesfurniture.data.model.PurchaseItem;
import com.example.salesfurniture.data.model.StockMovement;
import com.example.salesfurniture.data.model.Supplier;
import com.example.salesfurniture.data.model.User;

import java.math.BigDecimal;
import java.util.ArrayList;
import java.util.List;
import java.util.Locale;

/**
 * Maps Laravel API DTOs into the Android app's domain models.
 */
public final class LaravelMapper {

    private LaravelMapper() {}

    public static User toUser(LaravelApiModels.LaravelUser dto) {
        if (dto == null) return null;
        User u = new User(
                String.valueOf(dto.id),
                dto.name != null ? dto.name : "",
                dto.email != null ? dto.email : "",
                dto.role != null ? dto.role : "cashier"
        );
        String rawAvatar = (dto.avatarUrl != null && !dto.avatarUrl.isEmpty()) ? dto.avatarUrl : dto.avatar;
        u.setAvatarUrl(resolveMediaUrl(rawAvatar));
        return u;
    }

    public static List<User> toUsers(List<LaravelApiModels.LaravelUser> list) {
        List<User> result = new ArrayList<>();
        if (list != null) {
            for (LaravelApiModels.LaravelUser dto : list) {
                User u = toUser(dto);
                if (u != null) result.add(u);
            }
        }
        return result;
    }

    public static Category toCategory(LaravelApiModels.LaravelCategory dto) {
        if (dto == null) return null;
        return new Category(
                String.valueOf(dto.id),
                dto.name != null ? dto.name : "",
                resolveMediaUrl(dto.image)
        );
    }

    public static List<Category> toCategories(List<LaravelApiModels.LaravelCategory> list) {
        List<Category> result = new ArrayList<>();
        if (list != null) {
            for (LaravelApiModels.LaravelCategory dto : list) {
                Category c = toCategory(dto);
                if (c != null) result.add(c);
            }
        }
        return result;
    }

    public static Product toProduct(LaravelApiModels.LaravelProduct dto) {
        if (dto == null) return null;
        String catId = dto.categoryId != null ? String.valueOf(dto.categoryId) : "";
        String catName = dto.category != null && dto.category.name != null ? dto.category.name : "Furniture";
        String sku = (dto.sku != null && !dto.sku.isEmpty())
                ? dto.sku
                : String.format(Locale.US, "SKU-%04d", dto.id);
        int reorder = dto.reorderLevel != null ? dto.reorderLevel : 5;
        Product product = new Product(
                String.valueOf(dto.id),
                catId,
                catName,
                dto.name != null ? dto.name : "",
                sku,
                dto.barcode != null ? dto.barcode : "",
                dto.price != null ? dto.price : BigDecimal.ZERO,
                dto.stock,
                reorder,
                resolveMediaUrl(dto.image)
        );
        product.setDescription(dto.description != null ? dto.description : "");
        return product;
    }

    public static List<Product> toProducts(List<LaravelApiModels.LaravelProduct> list) {
        List<Product> result = new ArrayList<>();
        if (list != null) {
            for (LaravelApiModels.LaravelProduct dto : list) {
                Product p = toProduct(dto);
                if (p != null) result.add(p);
            }
        }
        return result;
    }

    public static Customer toCustomer(LaravelApiModels.LaravelCustomer dto) {
        if (dto == null) return null;
        return new Customer(
                String.valueOf(dto.id),
                dto.name != null ? dto.name : "",
                dto.phone != null ? dto.phone : "",
                dto.email != null ? dto.email : "",
                dto.address != null ? dto.address : "",
                "",
                dto.createdAt != null ? dto.createdAt : ""
        );
    }

    public static List<Customer> toCustomers(List<LaravelApiModels.LaravelCustomer> list) {
        List<Customer> result = new ArrayList<>();
        if (list != null) {
            for (LaravelApiModels.LaravelCustomer dto : list) {
                Customer c = toCustomer(dto);
                if (c != null) result.add(c);
            }
        }
        return result;
    }

    public static CashierShift toCashierShift(LaravelApiModels.LaravelCashierShift dto) {
        if (dto == null) return null;
        String userName = dto.cashier != null && dto.cashier.getName() != null
                ? dto.cashier.getName()
                : "Cashier";
        BigDecimal opening = dto.openingCash != null ? dto.openingCash : BigDecimal.ZERO;
        CashierShift shift = new CashierShift(
                String.valueOf(dto.id),
                String.valueOf(dto.userId),
                userName,
                opening,
                dto.openedAt != null ? dto.openedAt : ""
        );

        BigDecimal expected = dto.currentExpectedCash != null
                ? dto.currentExpectedCash
                : (dto.expectedCash != null ? dto.expectedCash : opening);
        shift.setExpectedCash(expected);

        BigDecimal cashReceived = dto.currentCashReceived != null
                ? dto.currentCashReceived
                : (dto.cashReceived != null ? dto.cashReceived : BigDecimal.ZERO);
        shift.setTotalSalesAmount(cashReceived);

        if (dto.countedCash != null) {
            shift.setClosingCash(dto.countedCash);
        }
        if (dto.discrepancyNote != null) {
            shift.setDiscrepancyNote(dto.discrepancyNote);
        }
        if (dto.closedAt != null && !dto.closedAt.isEmpty()) {
            shift.setStatus("CLOSED");
            shift.setClosedAt(dto.closedAt);
        } else {
            shift.setStatus("OPEN");
        }
        return shift;
    }

    public static Order toOrder(LaravelApiModels.LaravelOrder dto) {
        if (dto == null) return null;
        String orderNumber = String.valueOf(dto.id);
        String customerId = dto.customerId != null ? String.valueOf(dto.customerId) : "";
        String customerName = dto.customerName != null && !dto.customerName.isEmpty()
                ? dto.customerName
                : (dto.customer != null && dto.customer.name != null ? dto.customer.name : "Walk-in Customer");
        String shiftId = dto.cashierShiftId != null ? String.valueOf(dto.cashierShiftId) : "";
        BigDecimal total = dto.totalAmount != null ? dto.totalAmount : BigDecimal.ZERO;
        BigDecimal paid = dto.amountPaid != null ? dto.amountPaid : BigDecimal.ZERO;

        List<OrderItem> items = new ArrayList<>();
        if (dto.items != null) {
            for (LaravelApiModels.LaravelOrderItem itemDto : dto.items) {
                String pName = itemDto.product != null && itemDto.product.name != null
                        ? itemDto.product.name
                        : "Product #" + itemDto.productId;
                items.add(new OrderItem(
                        String.valueOf(itemDto.id),
                        orderNumber,
                        String.valueOf(itemDto.productId),
                        pName,
                        itemDto.price != null ? itemDto.price : BigDecimal.ZERO,
                        itemDto.quantity
                ));
            }
        }

        Order order = new Order(
                orderNumber,
                customerId,
                customerName,
                shiftId,
                total,
                total,
                paid,
                dto.createdAt != null ? dto.createdAt : "",
                items
        );
        if (dto.userId != null) {
            order.setUserId(String.valueOf(dto.userId));
        }
        if (dto.shippingAddress != null) {
            order.setShippingAddress(dto.shippingAddress);
        }

        List<OrderPayment> payments = new ArrayList<>();
        if (dto.payments != null) {
            for (LaravelApiModels.LaravelOrderPayment payDto : dto.payments) {
                payments.add(new OrderPayment(
                        String.valueOf(payDto.id),
                        orderNumber,
                        payDto.amount != null ? payDto.amount : BigDecimal.ZERO,
                        payDto.paymentMethod != null ? payDto.paymentMethod.toUpperCase(Locale.US) : "CASH",
                        payDto.paidAt != null ? payDto.paidAt : "",
                        payDto.reference != null ? payDto.reference : ""
                ));
            }
        }
        order.setPayments(payments);

        List<OrderReturn> returns = new ArrayList<>();
        if (dto.returns != null) {
            for (LaravelApiModels.LaravelOrderReturn retDto : dto.returns) {
                OrderReturn r = toOrderReturn(retDto);
                if (r != null) returns.add(r);
            }
        }
        order.setReturns(returns);

        BigDecimal due = dto.balanceDue != null
                ? dto.balanceDue
                : total.subtract(paid).max(BigDecimal.ZERO);
        order.setBalanceDue(due);
        order.setStatus(normalizeOrderStatus(dto.status, due));
        return order;
    }

    public static List<Order> toOrders(List<LaravelApiModels.LaravelOrder> list) {
        List<Order> result = new ArrayList<>();
        if (list != null) {
            for (LaravelApiModels.LaravelOrder dto : list) {
                Order o = toOrder(dto);
                if (o != null) result.add(o);
            }
        }
        return result;
    }

    public static OrderReturn toOrderReturn(LaravelApiModels.LaravelOrderReturn dto) {
        if (dto == null) return null;
        List<OrderReturnItem> items = new ArrayList<>();
        if (dto.items != null) {
            for (LaravelApiModels.LaravelOrderReturnItem i : dto.items) {
                items.add(new OrderReturnItem(
                        String.valueOf(i.id),
                        String.valueOf(dto.id),
                        String.valueOf(i.orderItemId),
                        i.productId != null ? String.valueOf(i.productId) : "",
                        i.productName != null ? i.productName : "",
                        i.quantity,
                        i.unitPrice != null ? i.unitPrice : BigDecimal.ZERO
                ));
            }
        }
        BigDecimal refund = dto.refundAmount != null
                ? dto.refundAmount
                : (dto.returnedAmount != null ? dto.returnedAmount : BigDecimal.ZERO);
        return new OrderReturn(
                String.valueOf(dto.id),
                String.valueOf(dto.orderId),
                dto.reason != null ? dto.reason : "",
                refund,
                dto.returnedAt != null ? dto.returnedAt : "",
                items
        );
    }

    public static Supplier toSupplier(LaravelApiModels.LaravelSupplier dto) {
        if (dto == null) return null;
        return new Supplier(
                String.valueOf(dto.id),
                dto.name != null ? dto.name : "",
                dto.contactName != null ? dto.contactName : "",
                dto.phone != null ? dto.phone : "",
                dto.email != null ? dto.email : ""
        );
    }

    public static List<Supplier> toSuppliers(List<LaravelApiModels.LaravelSupplier> list) {
        List<Supplier> result = new ArrayList<>();
        if (list != null) {
            for (LaravelApiModels.LaravelSupplier dto : list) {
                Supplier s = toSupplier(dto);
                if (s != null) result.add(s);
            }
        }
        return result;
    }

    public static Purchase toPurchase(LaravelApiModels.LaravelPurchase dto) {
        if (dto == null) return null;
        String supplierName = dto.supplier != null && dto.supplier.name != null ? dto.supplier.name : "";
        List<PurchaseItem> items = new ArrayList<>();
        if (dto.items != null) {
            for (LaravelApiModels.LaravelPurchaseItem i : dto.items) {
                String pName = i.product != null && i.product.name != null ? i.product.name : "Product #" + i.productId;
                items.add(new PurchaseItem(
                        String.valueOf(i.productId),
                        pName,
                        i.quantity,
                        i.unitCost != null ? i.unitCost : BigDecimal.ZERO
                ));
            }
        }
        return new Purchase(
                String.valueOf(dto.id),
                String.valueOf(dto.supplierId),
                supplierName,
                dto.status != null ? dto.status.toUpperCase(Locale.US) : "COMPLETED",
                dto.totalAmount != null ? dto.totalAmount : BigDecimal.ZERO,
                dto.receivedAt != null ? dto.receivedAt : "",
                items
        );
    }

    public static StockMovement toStockMovement(LaravelApiModels.LaravelStockMovement dto) {
        if (dto == null) return null;
        String prodName = dto.productName != null && !dto.productName.isEmpty()
                ? dto.productName
                : (dto.product != null && dto.product.name != null ? dto.product.name : "Product");
        String ref = dto.referenceType != null && dto.referenceId != null
                ? dto.referenceType.toUpperCase(Locale.US) + "-" + dto.referenceId
                : (dto.reason != null ? dto.reason : "");
        return new StockMovement(
                String.valueOf(dto.id),
                dto.productId != null ? String.valueOf(dto.productId) : "",
                prodName,
                dto.movementType != null ? dto.movementType.toUpperCase(Locale.US) : "ADJUSTMENT",
                dto.quantityDelta,
                ref,
                dto.createdAt != null ? dto.createdAt : ""
        );
    }

    public static List<StockMovement> toStockMovements(List<LaravelApiModels.LaravelStockMovement> list) {
        List<StockMovement> result = new ArrayList<>();
        if (list != null) {
            for (LaravelApiModels.LaravelStockMovement dto : list) {
                StockMovement sm = toStockMovement(dto);
                if (sm != null) result.add(sm);
            }
        }
        return result;
    }

    private static String normalizeOrderStatus(String rawStatus, BigDecimal balanceDue) {
        if (rawStatus == null || rawStatus.trim().isEmpty()) {
            return balanceDue.compareTo(BigDecimal.ZERO) <= 0 ? "PAID" : "PARTIAL";
        }
        String upper = rawStatus.trim().toUpperCase(Locale.US);
        if (upper.contains("RETURN")) return "RETURNED";
        if (upper.contains("CANCEL")) return "CANCELLED";
        if (upper.contains("PARTIAL") || upper.contains("PENDING") || upper.contains("UNPAID")) {
            return balanceDue.compareTo(BigDecimal.ZERO) <= 0 ? "PAID" : "PARTIAL";
        }
        if (upper.contains("COMPLETE") || upper.contains("PAID")) return "PAID";
        return upper;
    }

    public static String resolveMediaUrl(String imagePath) {
        if (imagePath == null || imagePath.trim().isEmpty()) {
            return "";
        }
        String trimmed = imagePath.trim();
        String base = BuildConfig.BASE_URL;
        int apiIdx = base.indexOf("/api");
        String hostBase = apiIdx > 0 ? base.substring(0, apiIdx) : base;
        if (!hostBase.endsWith("/")) hostBase += "/";

        if (trimmed.startsWith("http://localhost:8000/")) {
            return hostBase + trimmed.substring("http://localhost:8000/".length());
        }
        if (trimmed.startsWith("http://127.0.0.1:8000/")) {
            return hostBase + trimmed.substring("http://127.0.0.1:8000/".length());
        }
        if (trimmed.startsWith("http://") || trimmed.startsWith("https://")) {
            return trimmed;
        }
        if (trimmed.startsWith("/")) trimmed = trimmed.substring(1);
        if (!trimmed.startsWith("storage/")) {
            trimmed = "storage/" + trimmed;
        }
        return hostBase + trimmed;
    }
}
