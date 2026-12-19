<?php

$HOME = realpath(__DIR__).'/../../../../..';
require_once $HOME.'/tests/class/Common_TestCase.php';

/**
 * 受注編集画面で, 商品の「変更」から商品を選択したときの処理のテスト.
 */
class LC_Page_Admin_Order_EditTest extends Common_TestCase
{
    /** @var LC_Page_Admin_Order_Edit_Ex */
    private $objPage;

    /** @var SC_FormParam_Ex */
    private $objFormParam;

    /** @var array 受注に含まれる商品の商品規格ID */
    private $arrProductClassIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->objPage = new LC_Page_Admin_Order_Edit_Ex();
        $this->objFormParam = new SC_FormParam_Ex();
        $this->objPage->lfInitParam($this->objFormParam);

        // 規格なしの商品 2 点を含む受注 (お届け先 1 件)
        $arrParams = [];
        for ($i = 0; $i < 2; $i++) {
            $arrProductsClass = $this->createProductsClass(0);
            $this->arrProductClassIds[] = $arrProductsClass['product_class_id'];

            $arrParams['product_id'][$i] = $arrProductsClass['product_id'];
            $arrParams['product_class_id'][$i] = $arrProductsClass['product_class_id'];
            $arrParams['product_code'][$i] = $arrProductsClass['product_code'];
            $arrParams['product_name'][$i] = 'product'.$i;
            $arrParams['classcategory_name1'][$i] = '';
            $arrParams['classcategory_name2'][$i] = '';
            $arrParams['price'][$i] = $arrProductsClass['price02'];
            $arrParams['quantity'][$i] = 1;

            $arrParams['shipment_product_class_id'][0][$i] = $arrProductsClass['product_class_id'];
            $arrParams['shipment_product_code'][0][$i] = $arrProductsClass['product_code'];
            $arrParams['shipment_product_name'][0][$i] = 'product'.$i;
            $arrParams['shipment_classcategory_name1'][0][$i] = '';
            $arrParams['shipment_classcategory_name2'][0][$i] = '';
            $arrParams['shipment_price'][0][$i] = $arrProductsClass['price02'];
            $arrParams['shipment_quantity'][0][$i] = 1;
        }
        $arrParams['select_shipping_id'] = 0;
        $this->objFormParam->setParam($arrParams);
    }

    public function testShipmentEditProduct規格名がすべて空の受注で規格なしの商品に変更できる()
    {
        $arrProductsClass = $this->createProductsClass(0);

        $this->objPage->shipmentEditProduct($this->objFormParam, $arrProductsClass['product_class_id'], 1);

        $this->expected = [$this->arrProductClassIds[0], $arrProductsClass['product_class_id']];
        $this->actual = $this->objFormParam->getValue('shipment_product_class_id')[0];
        $this->verify();

        $this->assertSame(1, $this->objFormParam->getValue('shipment_quantity')[0][1]);
    }

    public function testShipmentEditProduct規格名がすべて空の受注で規格ありの商品に変更すると規格名が保持される()
    {
        $arrProductsClass = $this->createProductsClass(3);
        $objProduct = new SC_Product_Ex();
        $arrProductInfo = $objProduct->getDetailAndProductsClass($arrProductsClass['product_class_id']);
        $this->assertNotEmpty($arrProductInfo['classcategory_name1']);

        $this->objPage->shipmentEditProduct($this->objFormParam, $arrProductsClass['product_class_id'], 1);

        $this->expected = [
            'product_class_id' => $arrProductsClass['product_class_id'],
            'classcategory_name1' => $arrProductInfo['classcategory_name1'],
            'classcategory_name2' => $arrProductInfo['classcategory_name2'],
        ];
        $this->actual = [
            'product_class_id' => $this->objFormParam->getValue('shipment_product_class_id')[0][1],
            'classcategory_name1' => $this->objFormParam->getValue('shipment_classcategory_name1')[0][1],
            'classcategory_name2' => $this->objFormParam->getValue('shipment_classcategory_name2')[0][1],
        ];
        $this->verify();
    }

    /**
     * 商品を生成し, その商品規格を 1 件返す.
     *
     * @param int $product_class_num 規格の数. 0 の場合は規格なしの商品
     *
     * @return array dtb_products_class の行
     */
    private function createProductsClass($product_class_num)
    {
        $product_id = $this->objGenerator->createProduct(null, $product_class_num);
        $where = 'product_id = ? AND del_flg = 0';
        if ($product_class_num > 0) {
            $where .= ' AND classcategory_id1 <> 0';
        }
        $this->objQuery->setOrder('product_class_id');

        return $this->objQuery->getRow('*', 'dtb_products_class', $where, [$product_id]);
    }
}
