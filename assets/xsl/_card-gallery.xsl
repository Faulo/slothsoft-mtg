<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="1.0" xmlns="http://www.w3.org/1999/xhtml" xmlns:xsl="http://www.w3.org/1999/XSL/Transform"
                xmlns:smo="http://schema.slothsoft.net/mtg/oracle" xmlns:sfm="http://schema.slothsoft.net/farah/module"
                xmlns:sfd="http://schema.slothsoft.net/farah/dictionary" exclude-result-prefixes="smo sfm sfd">

    <xsl:import href="farah://slothsoft@mtg/xsl/global" />

    <xsl:template match="/">
        <xsl:variable name="cards" select=".//smo:card" />
        <xsl:variable name="localized-title" select="id('CardGalleryTitle')[parent::sfd:dictionary/parent::sfm:document-info[@name = 'loca']]" />
        <xsl:variable name="localized-empty" select="id('CardGalleryEmpty')[parent::sfd:dictionary/parent::sfm:document-info[@name = 'loca']]" />
        <xsl:variable name="title">
            <xsl:choose>
                <xsl:when test="$localized-title">
                    <xsl:value-of select="$localized-title" />
                </xsl:when>
                <xsl:otherwise>Card Gallery</xsl:otherwise>
            </xsl:choose>
        </xsl:variable>
        <html>
            <head>
                <title>
                    <xsl:value-of select="$title" />
                </title>
                <meta name="viewport" content="width=device-width, initial-scale=1" />
            </head>
            <body>
                <xsl:call-template name="sites.head" />
                <main>
                    <h1>
                        <xsl:value-of select="$title" />
                    </h1>
                    <xsl:choose>
                        <xsl:when test="$cards">
                            <ul class="cardList">
                                <xsl:for-each select="$cards">
                                    <li>
                                        <xsl:call-template name="card">
                                            <xsl:with-param name="card" select="." />
                                            <xsl:with-param name="mode" select="'view'" />
                                            <xsl:with-param name="open" select="true()" />
                                        </xsl:call-template>
                                    </li>
                                </xsl:for-each>
                            </ul>
                        </xsl:when>
                        <xsl:otherwise>
                            <p>
                                <xsl:choose>
                                    <xsl:when test="$localized-empty">
                                        <xsl:value-of select="$localized-empty" />
                                    </xsl:when>
                                    <xsl:otherwise>No cards to display.</xsl:otherwise>
                                </xsl:choose>
                            </p>
                        </xsl:otherwise>
                    </xsl:choose>
                </main>
            </body>
        </html>
    </xsl:template>
</xsl:stylesheet>
