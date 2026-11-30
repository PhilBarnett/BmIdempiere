package za.co.ntier.woocommerce;

import java.util.List;
import java.util.Properties;

import org.compiere.model.MProduct;
import org.compiere.model.MSysConfig;
import org.compiere.model.Query;
import org.compiere.util.AdempiereUserError;

/** Resolves which separately supplied control belongs to a motorised curtain order. */
public final class WooCurtainControl {

	private WooCurtainControl() {
	}

	public static MProduct findAccessory(Properties ctx, String trxName, int clientId, int orgId,
			String choice) {
		if ("Connect to Existing Alpha System".equals(choice)) {
			return null;
		}
		String configKey = switch (choice) {
		case "Alpha Remote Control" -> "BM_WOO_CURTAIN_REMOTE_PRODUCT";
		case "Alpha Neo Smart-Home Control" -> "BM_WOO_CURTAIN_NEO_PRODUCT";
		default -> throw new AdempiereUserError("Unsupported curtain control choice: " + choice);
		};
		return findProduct(ctx, trxName, clientId, orgId, configKey, true);
	}

	public static MProduct findMotor(Properties ctx, String trxName, int clientId, int orgId,
			String choice) {
		String configKey = switch (choice) {
		case "Alpha 240V Hardwired Motor" -> "BM_WOO_CURTAIN_AC_MOTOR_PRODUCT";
		case "Alpha Rechargeable Motor" -> "BM_WOO_CURTAIN_DC_MOTOR_PRODUCT";
		default -> throw new AdempiereUserError("Unsupported curtain motor power choice: " + choice);
		};
		return findProduct(ctx, trxName, clientId, orgId, configKey, false);
	}

	private static MProduct findProduct(Properties ctx, String trxName, int clientId, int orgId,
			String configKey, boolean soldSeparately) {
		String searchKey = MSysConfig.getValue(configKey, "", clientId, orgId).strip();
		if (searchKey.isEmpty()) {
			throw new AdempiereUserError("Configure " + configKey + " with the ERP product search key.");
		}
		List<MProduct> products = new Query(ctx, MProduct.Table_Name,
				"Value=? AND AD_Client_ID=? AND AD_Org_ID IN (0, ?)"
						+ " AND ProductType='I' AND IsStocked='Y'" + (soldSeparately ? " AND IsSold='Y'" : ""), trxName)
				.setParameters(searchKey, clientId, orgId).setOnlyActiveRecords(true).list();
		if (products.size() != 1) {
			throw new AdempiereUserError(configKey + " must resolve to one active, stocked ERP product"
					+ (soldSeparately ? " available for sale." : "."));
		}
		return products.get(0);
	}
}
